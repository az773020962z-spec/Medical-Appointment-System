"""Inventory team-owned files. Run from anywhere with Python 3 (standard library)."""
from pathlib import Path
import csv
import hashlib
import json
import re
import zipfile
import xml.etree.ElementTree as ET

ROOT = Path(__file__).resolve().parents[2]
EXCLUDED = {".git", "vendor", "node_modules", "build", ".dart_tool", ".gradle",
            ".kotlin", "__pycache__", ".idea", ".vscode", "storage", "ephemeral", ".symlinks"}
GENERATED = {"GeneratedPluginRegistrant.java", "generated_plugin_registrant.cc",
             "generated_plugin_registrant.h", "generated_plugins.cmake"}
REPORT = ROOT / "docs/09-development-guide/maps/architecture-inventory.csv"

def files():
    import os
    for directory, dirs, names in os.walk(ROOT):
        dirs[:] = [d for d in dirs if d not in EXCLUDED and not (d == "cache" and Path(directory).name == "bootstrap")]
        for name in names:
            path = Path(directory) / name
            if path == REPORT or path.name == "architecture-changes.csv" or name == "local.properties" or name.endswith((".log", ".sqlite", ".db", ".jks", ".pem", ".key")):
                continue
            if name.startswith(".env") and not any(x in name for x in ("example", "testing", "sample", "template")):
                continue
            yield path

def text(path):
    if path.suffix == ".docx":
        try:
            with zipfile.ZipFile(path) as archive:
                root = ET.fromstring(archive.read("word/document.xml"))
            return "\n".join("".join(t.text or "" for t in p.findall(".//{*}t")) for p in root.findall(".//{*}p"))
        except (zipfile.BadZipFile, KeyError, ET.ParseError):
            return ""
    if path.suffix.lower() in {".png", ".jpg", ".jar", ".ico", ".ttf", ".pdf"}:
        return ""
    return path.read_text(encoding="utf-8-sig", errors="replace")

def inventory():
    paths = sorted(files())
    contents = {p: text(p) for p in paths}
    classes = {}
    for p, source in contents.items():
        namespace = re.search(r"namespace\s+([^;]+);", source) if p.suffix == ".php" else None
        declared = re.findall(r"\b(?:class|enum|interface|trait)\s+(\w+)", source) if p.suffix in {".php", ".dart"} else []
        for name in declared:
            classes[(namespace[1] + "\\" if namespace else "") + name] = p
    hashes = {}
    for p in paths:
        if p.stat().st_size > 100:
            hashes.setdefault(hashlib.sha256(p.read_bytes()).hexdigest(), []).append(p)
    duplicates = {p: [str(q.relative_to(ROOT)).replace("\\", "/") for q in group if q != p]
                  for group in hashes.values() if len(group) > 1 for p in group}
    rows = []
    for p, source in contents.items():
        rel = p.relative_to(ROOT).as_posix()
        mod = re.search(r"app/Modules/([^/]+)", rel)
        feature = re.search(r"lib/features/([^/]+)", rel)
        module = mod[1] if mod else feature[1] if feature else "shared/framework" if rel.startswith(("backend/", "mobile/")) else rel.split("/")[0]
        layer = next((v for k,v in [("/Application/","Application"),("/Domain/","Domain"),("/Infrastructure/","Infrastructure"),("/Controllers/","Presentation"),("/Middleware/","Presentation"),("/Console/","Presentation"),("/views/","Presentation"),("/routes/","Presentation"),("/Models/","Infrastructure"),("/Services/","Application (legacy)"),("/presentation/","Presentation"),("/data/","Infrastructure"),("/domain/","Domain"),("/config/","Configuration"),("/tests/","Test"),("/test/","Test")] if k in "/"+rel), "Documentation/asset/configuration")
        status = "implemented source; module completeness requires tests/review"
        if not source.strip() or p.name == ".gitkeep": status = "structural placeholder"
        elif p.suffix == ".php" and re.search(r"قالب هيكلي|abstract class \w+\s*\{\s*\}", source): status = "structural placeholder"
        elif p.name in GENERATED: status = "framework generated source"
        elif layer.startswith("Documentation"): status = "reference/source document"
        names = re.findall(r"\b(?:class|enum|interface|trait)\s+(\w+)", source) if p.suffix in {".php", ".dart"} else []
        functions = re.findall(r"\bfunction\s+(\w+)\s*\(", source) if p.suffix == ".php" else re.findall(r"(?:Future<[^>]+>|void|Widget|State<[^>]+>)\s+(\w+)\s*\(", source) if p.suffix == ".dart" else []
        deps = re.findall(r"(?m)^use\s+([^;]+);", source) if p.suffix == ".php" else re.findall(r"(?:import|export)\s+['\"]([^'\"]+)", source) if p.suffix == ".dart" else []
        tables = sorted(set(re.findall(r"(?:table|join|from)\(['\"]([^'\"]+)", source))) if p.suffix == ".php" else []
        writes = sorted(set(re.findall(r"(?:DB::|->)table\(['\"]([^'\"]+)['\"]\)(?:(?!;).)*?->(?:insert|upsert|update|delete|insertGetId|updateOrInsert)\(", source, re.S))) if p.suffix == ".php" else []
        reads = sorted(set(tables) - set(writes))
        if p.suffix == ".php" and re.search(r"table\(\$", source):
            reads.append("dynamic table: review method contract")
        if "/Models/" in rel:
            owned = re.search(r"protected \$table = ['\"]([^'\"]+)", source)
            if owned: reads.append("model mapping: " + owned[1])
        if rel in ("backend/app/Models/User.php", "backend/database/factories/UserFactory.php", "backend/database/seeders/DatabaseSeeder.php"):
            status = "framework scaffold; use not established for medical schema"
        callers = sorted({q.relative_to(ROOT).as_posix() for c,owner in classes.items() if owner == p for q,s in contents.items() if q!=p and c in s})
        problems=[]
        if p in duplicates: problems.append("byte duplicate; purpose requires review")
        if p.suffix==".php" and ("/Controllers/" in rel or "/Console/" in rel) and "DB::" in source: problems.append("SQL in presentation")
        if p.suffix==".dart" and "/app/" in rel and "HttpClient" in source: problems.append("network in application widget file")
        if rel in ("backend/app/Models/User.php","backend/database/factories/UserFactory.php"): problems.append("stock users schema differs from medical users")
        action = "preserve until functional decision" if "stock users" in " ".join(problems) else "document reserved scope" if status=="structural placeholder" else "review dependencies" if problems else "retain"
        purpose = {
            "StaffAdministration": "Coordinate staff creation/bootstrap/role changes across owners in one transaction",
            "RecordConnectionCheck": "Atomically record diagnostic audit and pending outbox event",
            "AccountStore": "Authentication-owned account and RBAC persistence",
            "AuthorizationService": "Read active account permission through RBAC",
            "StaffAccountRules": "Preserve shared staff input rules and entry-specific uniqueness",
            "EmployeeDirectory": "MasterData employee persistence and scoped reads",
            "CatalogStore": "MasterData department/room queries and persistence",
            "CenterCatalog": "Authorize center catalog and coordinate creation with audit",
            "AuditLogWriter": "Append audit entry within caller transaction",
            "OutboxService": "Persist outgoing pending event; delivery remains unimplemented",
            "TechnicalErrorLog": "Capture sanitized technical errors and read recent role-local files",
            "PatientLoginService": "Timeboxed authentication for active patient accounts",
            "MedicalAccount": "UUID account Eloquent/Sanctum adapter with stable polymorphic name",
            "cloud_health": "GET /up with timeout and protocol checks",
            "connection_page": "Connection loading/failure/retry/success display",
            "app": "Framework/application composition; inspect path for platform",
        }.get(p.stem)
        if not purpose and p.suffix == ".md":
            heading = re.search(r"(?m)^#\\s+(.+)", source)
            purpose = heading[1] if heading else p.stem
        if not purpose and status == "structural placeholder":
            purpose = "Reserved " + module + " scope; no executable feature"
        rows.append(dict(path=rel,kind=p.suffix or "metadata",module=module,layer=layer,
                         responsibility=purpose or "; ".join(names) or p.stem,classes="; ".join(names),
                         functions="; ".join(functions),dependencies="; ".join(deps),
                         callers="; ".join(callers),tables="; ".join(tables),read_tables="; ".join(reads),write_tables="; ".join(writes),evidence="static extraction; dynamic calls and SQL semantics require review",status=status,
                         problems="; ".join(problems),action=action,duplicates="; ".join(duplicates.get(p,[]))))
    REPORT.parent.mkdir(parents=True,exist_ok=True)
    with REPORT.open("w",encoding="utf-8-sig",newline="") as f:
        writer=csv.DictWriter(f,fieldnames=list(rows[0]));writer.writeheader();writer.writerows(rows)
    print(json.dumps({"files":len(rows),"php":sum(p.suffix==".php" for p in paths),
                      "docx_read":sum(p.suffix==".docx" for p in paths),
                      "placeholders":sum(r["status"]=="structural placeholder" for r in rows)},ensure_ascii=False))
if __name__ == "__main__":
    inventory()
