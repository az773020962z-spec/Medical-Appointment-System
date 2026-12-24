"""Static architecture boundaries for team source. No packages or database access."""
from pathlib import Path
import re
import sys

ROOT = Path(__file__).resolve().parents[2]
APP = ROOT / "backend/app"
errors = []
graph = {}
owners = {
    "users": "Authentication", "roles": "Authentication", "permissions": "Authentication",
    "user_roles": "Authentication", "role_permissions": "Authentication",
    "personal_access_tokens": "Authentication",
    "medical_centers": "MasterData", "departments": "MasterData", "rooms": "MasterData",
    "employees": "MasterData", "audit_logs": "Audit", "sync_events": "Synchronization",
}
for module, tables in {
    "Authentication": "staff_factors staff_device_trust",
    "Patients": "patients patient_accounts",
    "Doctors": "doctors specialties doctor_specialties doctor_departments services doctor_services service_prices",
    "Scheduling": "schedule_templates shifts shift_breaks schedule_exceptions financial_review_schedules",
    "Capacity": "daily_capacities capacity_pools capacity_allocations",
    "Appointments": "appointments appointment_changes",
    "Finance": "financial_obligations payments payment_receipts refunds patient_credits credit_allocations cash_drawers cash_sessions financial_entries",
    "Attendance": "attendance_records",
    "Queue": "queues queue_entries call_attempts",
    "Visits": "visits visit_events",
    "Notifications": "notifications device_tokens",
    "Synchronization": "capacity_ownership ownership_transfers sync_events sync_conflicts",
    "Settings": "policies policy_versions",
    "MasterData": "medical_centers departments rooms employees payment_methods collection_accounts reference_values",
}.items():
    owners.update({table: module for table in tables.split()})
# These existing writers select only hard-coded table names, never request input.
dynamic_tables = {
    "Modules/Authentication/Infrastructure/AccountStore.php",
    "Modules/MasterData/Infrastructure/CatalogStore.php",
}
for path in sorted(APP.rglob("*.php")):
    source = path.read_text(encoding="utf-8-sig")
    code = re.sub(r"/\*.*?\*/|//[^\n]*", "", source, flags=re.S)
    rel = path.relative_to(APP).as_posix()
    namespace = re.search(r"namespace\s+([^;]+);", code)
    expected = "App" + (("\\" + str(path.parent.relative_to(APP)).replace("/", "\\")) if path.parent != APP else "")
    if namespace and namespace[1] != expected:
        errors.append(f"{rel}: namespace does not match path")
    if ("/Controllers/" in "/" + rel or rel.startswith("Console/")) and re.search(r"\bDB::|->table\s*\(", code):
        errors.append(f"{rel}: SQL belongs to an owner infrastructure service")
    if "/Domain/" in "/" + rel and re.search(r"\bIlluminate\\|\bDB::|\bRequest\b|\bHttpClient\b", code):
        errors.append(f"{rel}: domain depends on framework/transport")
    module = re.match(r"Modules/([^/]+)/", rel)
    if module:
        name = module[1]
        graph.setdefault(name, set()).update(re.findall(r"\buse App\\Modules\\([^\\]+)\\", code))
        graph[name].discard(name)
    # Literal query-builder write chains. Dynamic/raw SQL still requires code review.
    for match in re.finditer(r"(?:DB::|->)table\(['\"]([^'\"]+)['\"]\)([^;]*);", code, re.S):
        table, chain = match.groups()
        if re.search(r"->(?:insert|insertGetId|upsert|update|updateOrInsert|delete|increment|decrement)\s*\(", chain):
            owner = owners.get(table)
            if owner and (not module or module[1] != owner):
                errors.append(f"{rel}: writes {table} owned by {owner}")
    if re.search(r"(?:DB::|->)table\(\$", code) and rel not in dynamic_tables:
        errors.append(f"{rel}: dynamic table requires an explicit reviewed ownership contract")

def visit(node, stack, done):
    if node in stack:
        errors.append("Module cycle: " + " -> ".join(stack + [node]))
        return
    if node in done:
        return
    for dependency in sorted(graph.get(node, [])):
        visit(dependency, stack + [node], done)
    done.add(node)

done = set()
for node in sorted(graph):
    visit(node, [], done)
for path in (ROOT / "mobile/lib").rglob("*.dart"):
    source = path.read_text(encoding="utf-8-sig")
    rel = path.relative_to(ROOT).as_posix()
    if "/presentation/" in rel and ("dart:io" in source or "HttpClient(" in source):
        errors.append(f"{rel}: network implementation in screen")
    if "/core/" in rel and re.search(r"(?:import|export)\s+['\"][^'\"]*features/", source):
        errors.append(f"{rel}: core depends on a feature")
if errors:
    print("\n".join(errors))
    sys.exit(1)
print("Architecture checks passed: namespaces, presentation SQL, domain boundaries, owner writes, module cycles, Flutter imports.")
print("Limits: static direct references only; dynamic calls, authorization, transactions and SQL triggers need tests/review.")
