#!/usr/bin/env bash
set -euo pipefail
cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."
# Build only from the checked-out commit, not local files or generated secrets.
mkdir -p dist
name=MALOY-VCommerce-1.0.0
git archive --format=zip --prefix="$name/" --output="dist/$name.zip" HEAD
python3 - "$name" <<'PY'
import pathlib, sys, zipfile
name=sys.argv[1]
with zipfile.ZipFile("dist/"+name+".zip") as z:
    assert z.testzip() is None, "ZIP integrity failure"
    files={p[len(name)+1:] for p in z.namelist() if not p.endswith("/") and p.startswith(name+"/")}
    required={"install.sh","install.ps1","docker-compose.yml","Dockerfile",".env.example","LICENSE","README.md","docs/INSTALLATION.md","docs/WALKTHROUGH.md","docs/VERIFICATION-EXERCISES.md","docs/SECURITY-CURRICULUM.md","docs/WEB-SECURITY-EXERCISES.md","docs/API-SECURITY-EXERCISES.md","docs/OIDC-SECURITY-EXERCISES.md","tests/Unit/OidcEducationTest.php","tests/Unit/ApiEducationTest.php","tests/Unit/WebEducationTest.php","tests/fixtures/check-web-evidence.py","docs/TRAINING-ARCHITECTURE.md","docs/PHASE-II-TRACKER.md","docs/M19-IMPLEMENTATION-STATUS.md","bin/verify-training-fixtures.php","app/Core/Training/TrainingBoundary.php","app/Core/Training/CatalogueFixtures.php","public/curriculum.html","public/assets/js/curriculum-data.js","public/assets/js/curriculum.js","public/verification.html","public/assets/js/verification.js","docs/WINDOWS-ACCEPTANCE.md","docs/TRAINING-GUIDE.md","docs/RELEASE-NOTES.md","public/assets/images/wsi-logo.webp","docs/assets/maloy-roy-orko.webp","public/lab.html","bin/migrate.php","bin/seed-roles.php","bin/seed-catalogue.php"}
    assert required <= files, f"Missing package files: {required-files}"
    for p in files:
        parts=pathlib.PurePosixPath(p).parts
        assert not any(x in (".git",".env","vendor","node_modules","dist","backups") or x.endswith((".pem",".key",".sql",".zip")) for x in parts), "Private or generated file in archive"
        assert not (p.startswith(("storage/private/","storage/logs/","storage/cache/")) and not p.endswith("/.gitkeep")), "Runtime data in archive"
print("Release candidate ZIP structure and private-file exclusions verified.")
PY
(cd dist; sha256sum "$name.zip" > SHA256SUMS.txt; sha256sum -c SHA256SUMS.txt)
