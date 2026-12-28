"""Check the fixed Web or API curriculum references against this run's PHPUnit JUnit report."""
import json
import sys
import xml.etree.ElementTree as ET

topics = json.load(sys.stdin)
group = sys.argv[2] if len(sys.argv) == 3 else "Web"
assert group in {"Web", "API"}, "Unknown curriculum group"
prefix = {"Web": "W", "API": "A"}[group]
selected = [topic for topic in topics if topic["group"] == group]
assert [topic["id"] for topic in selected] == [f"{prefix}{i:02}" for i in range(1, 11)]
cases = {}
for case in ET.parse(sys.argv[1]).iter("testcase"):
    class_name = case.get("class") or case.get("classname") or ""
    name = class_name.replace(".", "\\") + "::" + case.get("name", "")
    cases.setdefault(name, []).append(case)

for topic in selected:
    assert topic["fixture"] and topic["limit"] and topic["evidence"], topic["id"]
    for ref in topic["evidence"]:
        matches = cases.get(ref, [])
        assert len(matches) == 1, f"{topic['id']}: expected one result for {ref}"
        assert not any(child.tag in {"failure", "error", "skipped"} for child in matches[0]), f"{topic['id']}: non-passing {ref}"
        assert int(matches[0].get("assertions", "0")) > 0, f"{topic['id']}: no assertions in {ref}"
    print(f"{topic['id']}: {len(topic['evidence'])} named regression result(s) passed")
print(f"All ten {group} categories have passing selected-control regression evidence; not comprehensive OWASP coverage.")
