import pathlib, re, sys
p=pathlib.Path(sys.argv[1])
values=dict(line.split("=",1) for line in p.read_text(encoding="utf-8").splitlines() if "=" in line)
assert values["APP_ENV"]=="local"
assert values["APP_DEBUG"]=="false"
assert values["APP_URL"]=="http://127.0.0.1:8080"
assert values["DB_HOST"]=="mysql"
assert values["CHECKOUT_TEST_PAYMENTS"]==values["OIDC_ENABLED"]=="false"
assert values["DOCUMENT_RENDERER"]=="local"
secrets=[values[k] for k in ["APP_KEY","DB_PASSWORD","MYSQL_ROOT_PASSWORD","DOCUMENT_SERVICE_TOKEN"]]
assert all(re.fullmatch("[a-f0-9]{64}",s) for s in secrets)
assert len(set(secrets))==len(secrets)
print("Installer configuration: fresh independent secrets, loopback, optional features off.")
