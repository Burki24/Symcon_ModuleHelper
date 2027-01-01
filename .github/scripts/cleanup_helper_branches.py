#!/usr/bin/env python3
"""Remove unchanged helper-sync branches only after the bot PR has merged."""

import argparse
import json
import re
from urllib.parse import urlencode

from sync_helper_consumers import OWNER, ROOT, api, graphql, helper_sync_branch, pull_request_files

BOT = "burki24-helper-sync[bot]"
DELETE_REF = """
mutation($input: UpdateRefsInput!) {
  updateRefs(input: $input) { clientMutationId }
}
"""


def targets(consumers):
    result = {}
    for consumer in consumers:
        if consumer.get("cleanup_merged_branches") is not True:
            continue
        repo, base = consumer["repository"], consumer["branch"]
        if not re.fullmatch(rf"{OWNER}/[A-Za-z0-9_][A-Za-z0-9_.-]*", repo) or base.startswith("helper-sync/"):
            raise ValueError("Invalid helper cleanup target")
        result.setdefault(repo, set()).add(base)
    return result


def candidates(repo):
    # Finish pagination before deleting anything, so page boundaries stay stable.
    branches = {}
    page = 1
    while True:
        rows = api("GET", f"/repos/{repo}/branches?per_page=100&page={page}")
        if not isinstance(rows, list):
            raise RuntimeError("Unexpected branch list")
        for row in rows:
            name = row["name"]
            if name.startswith("helper-sync/") and row.get("protected") is False:
                branches[name] = row["commit"]["sha"]
        if len(rows) < 100:
            return branches
        page += 1


def verified_repository_id(repo, bases, branch, sha):
    """Return a repository ID only for a uniquely matched, unused merged bot head."""
    if not re.fullmatch(r"helper-sync/(?:[a-z0-9-]+/)?[a-z0-9-]+-v\d+\.\d+\.\d+", branch):
        return None
    if not re.fullmatch(r"[a-f0-9]{40}", sha) or sha == "0" * 40:
        return None

    path = f"/repos/{repo}"
    head = urlencode({"head": f"{OWNER}:{branch}"})
    pulls = api("GET", f"{path}/pulls?state=all&{head}&per_page=100")
    if len(pulls) >= 100 or any(p["state"] != "closed" for p in pulls):
        return None
    matches = [p for p in pulls if p["head"]["sha"] == sha and p.get("merged_at")]
    if len(matches) != 1:
        return None

    number = int(matches[0]["number"])
    pr = api("GET", f"{path}/pulls/{number}")
    base = pr["base"]["ref"]
    source = pr["head"]
    source_repo = source.get("repo") or {}
    title = re.fullmatch(r"CHORE: Update (\w+Helper|HelperBundle) to v(\d+\.\d+\.\d+)", pr["title"])
    if (
        pr["state"] != "closed" or pr.get("merged") is not True or pr.get("commits") != 1
        or pr["user"]["login"] != BOT or pr["user"]["type"] != "Bot"
        or base not in bases or pr["base"]["repo"]["full_name"] != repo
        or source_repo.get("full_name") != repo or source_repo.get("default_branch") == branch
        or source["ref"] != branch or source["sha"] != sha
        or not title or helper_sync_branch(base, *title.groups()) != branch
    ):
        return None

    commit = api("GET", f"{path}/commits/{sha}")
    if (
        commit["sha"] != sha or (commit.get("author") or {}).get("login") != BOT
        or commit["commit"]["message"] != pr["title"]
    ):
        return None
    files = pull_request_files(repo, number)
    if not files or len(files) != pr["changed_files"] or any(not f.startswith("libs/helper/") for f in files):
        return None
    for query in (head, urlencode({"base": branch})):
        if api("GET", f"{path}/pulls?state=open&{query}&per_page=1") != []:
            return None
    return source_repo["node_id"]


def cleanup(repo, bases, branch, sha, apply):
    repo_id = verified_repository_id(repo, bases, branch, sha)
    if not repo_id:
        return "kept"
    if not apply:
        return "would delete"
    # GitHub checks beforeOid atomically. Never retry with an unconditional delete.
    receipt = f"helper-cleanup-{sha}"
    result = graphql(DELETE_REF, {"input": {
        "repositoryId": repo_id,
        "clientMutationId": receipt,
        "refUpdates": [{
            "name": f"refs/heads/{branch}", "beforeOid": sha, "afterOid": "0" * 40,
        }],
    }})
    if result["updateRefs"]["clientMutationId"] != receipt:
        raise RuntimeError("GitHub did not confirm the requested deletion")
    return "deleted"


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--repositories", action="store_true", help="Print repository names for the app token")
    parser.add_argument("--apply", action="store_true", help="Delete verified branches instead of previewing")
    args = parser.parse_args()
    config = json.loads((ROOT / ".github/helper-consumers.json").read_text(encoding="utf-8"))
    selected = targets(config["consumers"])
    if not selected:
        raise SystemExit("No cleanup targets configured")
    if args.repositories:
        for repo in selected:
            print(repo.split("/")[1])
        return

    failures = 0
    for repo, bases in selected.items():
        try:
            branches = candidates(repo)
        except Exception as error:
            print(f"{repo}: branch listing failed: {error}")
            failures += 1
            continue
        print(f"{repo}: {len(branches)} candidate(s)")
        for branch, sha in branches.items():
            try:
                status = cleanup(repo, bases, branch, sha, args.apply)
                print(f"{repo} {branch}: {status}")
            except Exception as error:
                print(f"{repo} {branch}: cleanup failed: {error}")
                failures += 1
    if failures:
        raise SystemExit(f"{failures} cleanup check(s) failed")


if __name__ == "__main__":
    main()
