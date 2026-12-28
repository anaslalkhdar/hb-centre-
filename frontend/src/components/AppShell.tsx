import { useState } from "react";
import { useTranslation } from "react-i18next";
import { NavLink, Outlet } from "react-router-dom";
import { useAuth } from "../lib/auth";

const links = [
  { to: "/", key: "nav.dashboard", permission: "dashboard.view", end: true },
  { to: "/athletes", key: "nav.athletes", permission: "athletes.view", end: false },
  { to: "/agenda", key: "nav.agenda", permission: "appointments.view", end: false },
  { to: "/packages", key: "nav.packages", permission: "athlete_packages.view", end: false },
  { to: "/payments", key: "nav.payments", permission: "payments.view", end: false },
  { to: "/settings", key: "nav.settings", permission: "resources.view", end: false },
] as const;

function applyTheme(dark: boolean) {
  document.documentElement.classList.toggle("dark", dark);
  localStorage.setItem("theme", dark ? "dark" : "light");
}

export function AppShell() {
  const { t } = useTranslation();
  const { user, can, logout } = useAuth();
  const [open, setOpen] = useState(false);

  const visible = links.filter((link) => {
    if (link.to === "/settings") {
      return can("users.manage") || can("resources.manage") || can("audit.view") || can("business_hours.manage");
    }
    return can(link.permission);
  });

  return (
    <div className="min-h-screen md:grid md:grid-cols-[240px_1fr]">
      <aside className={`${open ? "block" : "hidden"} border-b border-[var(--line)] bg-[var(--card)] md:block md:border-r md:border-b-0`}>
        <div className="flex items-center gap-3 px-4 py-5">
          <span className="grid h-10 w-10 place-items-center rounded-xl bg-[var(--brand)] text-sm font-bold text-[var(--brand-ink)]">
            HB
          </span>
          <div>
            <div className="font-semibold">{t("app.name")}</div>
            <div className="text-xs text-[var(--muted)]">{t("app.city")}</div>
          </div>
        </div>
        <nav className="grid gap-1 px-3 pb-4">
          {visible.map((link) => (
            <NavLink
              key={link.to}
              to={link.to}
              end={link.end}
              onClick={() => setOpen(false)}
              className={({ isActive }) =>
                `rounded-lg px-3 py-2 text-sm ${isActive ? "bg-[var(--brand)] text-[var(--brand-ink)]" : "text-[var(--ink)]"}`
              }
            >
              {t(link.key)}
            </NavLink>
          ))}
        </nav>
      </aside>
      <div>
        <header className="flex items-center justify-between gap-3 border-b border-[var(--line)] px-4 py-3">
          <button type="button" className="text-sm md:hidden" onClick={() => setOpen((value) => !value)}>
            Menu
          </button>
          <div className="text-sm text-[var(--muted)]">{user?.name}</div>
          <div className="flex items-center gap-2">
            <button
              type="button"
              className="text-sm text-[var(--muted)]"
              onClick={() => applyTheme(!document.documentElement.classList.contains("dark"))}
            >
              {t("common.theme")}
            </button>
            <button
              type="button"
              className="text-sm"
              onClick={() => {
                void logout();
              }}
            >
              {t("nav.logout")}
            </button>
          </div>
        </header>
        <main className="p-4 md:p-6">
          <Outlet />
        </main>
      </div>
    </div>
  );
}
