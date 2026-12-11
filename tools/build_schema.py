#!/usr/bin/env python3
"""Embeds tools/tables_extra.sql and tools/extras.sql into schema.sql (idempotent). Run after editing either file."""
import os, re
root = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
p = os.path.join(root, "schema.sql"); s = open(p, encoding="utf-8").read()
def block(name): return f"-- BEGIN {name}\n" + open(os.path.join(root, "tools", {"FEATURE TABLES": "tables_extra.sql", "EXTRAS": "extras.sql"}[name]), encoding="utf-8").read().rstrip() + f"\n-- END {name}\n"
def put(s, name, before_marker=None):
    b, e = f"-- BEGIN {name}", f"-- END {name}\n"
    if b in s: return s[:s.index(b)] + block(name) + s[s.index(e) + len(e):]
    if before_marker:
        i = s.rfind("\n", 0, s.index(before_marker)); i = s.rfind("\n-- ====", 0, s.index(before_marker)) + 1
        return s[:i] + block(name) + "\n" + s[i:]
    return s.rstrip("\n") + "\n\n" + block(name)
def ensure(s, old, new):
    return s if new in s else (s.replace(old, new, 1) if old in s else (_ for _ in ()).throw(SystemExit("missing: " + old[:40])))
# one-time column additions on existing tables
s = ensure(s, "    is_active       TINYINT(1)   NOT NULL DEFAULT 1,  -- admin can disable an account\n",
              "    is_active       TINYINT(1)   NOT NULL DEFAULT 1,  -- admin can disable an account\n    is_verified     TINYINT(1)   NOT NULL DEFAULT 0,  -- ID document approved by the admin\n    avatar          VARCHAR(120) NULL,                 -- uploaded profile photo\n")
s = ensure(s, "    payment_status       ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',\n",
              "    payment_status       ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',\n    package_name         VARCHAR(20) NULL,\n    addons_text          VARCHAR(255) NULL,\n    coupon_code          VARCHAR(30) NULL,\n    discount_amount      INT NOT NULL DEFAULT 0,\n")
s = ensure(s, "    rating       TINYINT NOT NULL,\n    comment      TEXT,\n", "    rating       TINYINT NOT NULL,\n    comment      TEXT,\n    provider_reply TEXT NULL,\n    reply_at     TIMESTAMP NULL DEFAULT NULL,\n    is_hidden    TINYINT(1) NOT NULL DEFAULT 0,\n")
s = ensure(s, "    delivery_time_days  INT NOT NULL DEFAULT 3,\n    status              ENUM('active','paused') NOT NULL DEFAULT 'active',\n",
              "    delivery_time_days  INT NOT NULL DEFAULT 3,\n    cover               VARCHAR(120) NULL,\n    status              ENUM('active','paused') NOT NULL DEFAULT 'active',\n")
s = ensure(s, "    status               ENUM('created','paid','failed') NOT NULL DEFAULT 'created',\n", "    status               ENUM('created','paid','failed','refunded') NOT NULL DEFAULT 'created',\n    refund_id            VARCHAR(64) NULL,\n")
s = ensure(s, "DROP TABLE IF EXISTS payments, ", "DROP TABLE IF EXISTS login_attempts, password_resets, audit_log, disputes, provider_verifications, payouts, email_log, notifications, provider_availability, deliveries, gig_addons, gig_packages, coupons, favourites, cities, settings, payments, ")
s = put(s, "FEATURE TABLES", before_marker="-- DEMO DATA")
s = put(s, "EXTRAS")
open(p, "w", encoding="utf-8").write(s)
print("schema.sql updated,", len(s) // 1024, "KB")
