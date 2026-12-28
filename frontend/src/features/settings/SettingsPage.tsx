import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { Button, Card, inputClass } from "../../components/ui";
import { api } from "../../lib/api";
import { useAuth } from "../../lib/auth";
import { formatDateTime, roleLabel, specialtyLabel } from "../../lib/format";
import type { ActivityLog, AuthUser, HourWindow, PackagePlan, Page, Room, ServiceItem, Specialty, Technique } from "../../lib/types";

const tabs = ["users", "resources", "hours", "techniques", "plans", "services", "audit"] as const;
type Tab = (typeof tabs)[number];

export function SettingsPage() {
  const { t } = useTranslation();
  const { can } = useAuth();
  const allowed = tabs.filter((item) => {
    switch (item) {
      case "users":
        return can("users.manage");
      case "audit":
        return can("audit.view");
      case "hours":
        return can("business_hours.manage");
      case "plans":
        return can("package_plans.view");
      case "services":
        return can("services.view");
      case "techniques":
        return can("techniques.view");
      case "resources":
        return can("resources.view");
      default: {
        const exhaustive: never = item;
        return Boolean(exhaustive);
      }
    }
  });
  const [tab, setTab] = useState<Tab>(allowed[0] ?? "resources");

  return (
    <div className="grid gap-4">
      <h1 className="text-2xl font-semibold">{t("settings.title")}</h1>
      <div className="flex flex-wrap gap-2">
        {allowed.map((item) => (
          <Button key={item} tone={tab === item ? "primary" : "ghost"} onClick={() => setTab(item)}>
            {t(`settings.${item}`)}
          </Button>
        ))}
      </div>
      {tab === "users" && can("users.manage") ? <UsersPanel /> : null}
      {tab === "resources" && can("resources.manage") ? <ResourcesPanel /> : null}
      {tab === "hours" && can("business_hours.manage") ? <HoursPanel /> : null}
      {tab === "techniques" && can("techniques.manage") ? <TechniquesPanel /> : null}
      {tab === "plans" && can("package_plans.manage") ? <PlansPanel /> : null}
      {tab === "services" && can("services.manage") ? <ServicesPanel /> : null}
      {tab === "audit" && can("audit.view") ? <AuditPanel /> : null}
      {can("two_factor.manage") ? <TwoFactorPanel /> : null}
    </div>
  );
}

function UsersPanel() {
  const client = useQueryClient();
  const users = useQuery({ queryKey: ["users"], queryFn: () => api<Page<AuthUser>>("/api/v1/users") });
  const [form, setForm] = useState({ name: "", email: "", password: "HbCenter-Demo-2026!", role: "secretary", specialty: "physiotherapy" });
  const save = useMutation({
    mutationFn: () =>
      api("/api/v1/users", {
        method: "POST",
        body: JSON.stringify({
          ...form,
          specialty: form.role === "practitioner" ? form.specialty : null,
          is_active: true,
        }),
      }),
    onSuccess: () => client.invalidateQueries({ queryKey: ["users"] }),
  });

  return (
    <Card title="Utilisateurs">
      <ul className="mb-4 grid gap-2 text-sm">
        {users.data?.data.map((user) => (
          <li key={user.id}>
            {user.name} · {user.email} · {user.roles.map((role) => roleLabel(role)).join(", ")}
            {user.practitioner_profile ? ` · ${specialtyLabel(user.practitioner_profile.specialty)}` : ""}
          </li>
        ))}
      </ul>
      <div className="grid gap-2 md:grid-cols-2">
        <input className={inputClass} placeholder="Nom" value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} />
        <input className={inputClass} placeholder="E-mail" value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} />
        <input className={inputClass} placeholder="Mot de passe" value={form.password} onChange={(event) => setForm({ ...form, password: event.target.value })} />
        <select className={inputClass} value={form.role} onChange={(event) => setForm({ ...form, role: event.target.value })}>
          <option value="admin">Admin</option>
          <option value="practitioner">Soignant</option>
          <option value="secretary">Secrétaire</option>
        </select>
        {form.role === "practitioner" ? (
          <select className={inputClass} value={form.specialty} onChange={(event) => setForm({ ...form, specialty: event.target.value as Specialty })}>
            <option value="physiotherapy">Kinésithérapie</option>
            <option value="osteopathy">Ostéopathie</option>
            <option value="manual_therapy">Thérapie manuelle</option>
            <option value="physical_preparation">Préparation physique</option>
          </select>
        ) : null}
      </div>
      <div className="mt-3">
        <Button onClick={() => save.mutate()} disabled={save.isPending}>Créer</Button>
      </div>
    </Card>
  );
}

function ResourcesPanel() {
  const client = useQueryClient();
  const resources = useQuery({ queryKey: ["resources"], queryFn: () => api<Page<Room>>("/api/v1/resources") });
  const [name, setName] = useState("");
  const [code, setCode] = useState("");
  const save = useMutation({
    mutationFn: () => api("/api/v1/resources", { method: "POST", body: JSON.stringify({ name, code, color: "#0f766e", is_active: true, sort_order: 10 }) }),
    onSuccess: () => client.invalidateQueries({ queryKey: ["resources"] }),
  });
  return (
    <Card title="Ressources">
      <ul className="mb-3 text-sm">{resources.data?.data.map((room) => <li key={room.id}>{room.name}</li>)}</ul>
      <div className="flex flex-wrap gap-2">
        <input className={inputClass} placeholder="Nom" value={name} onChange={(event) => setName(event.target.value)} />
        <input className={inputClass} placeholder="code" value={code} onChange={(event) => setCode(event.target.value)} />
        <Button onClick={() => save.mutate()}>Ajouter</Button>
      </div>
    </Card>
  );
}

function HoursPanel() {
  const client = useQueryClient();
  const hours = useQuery({ queryKey: ["hours"], queryFn: () => api<{ data: HourWindow[] }>("/api/v1/business-hours") });
  const save = useMutation({
    mutationFn: () =>
      api("/api/v1/business-hours", {
        method: "PUT",
        body: JSON.stringify({
          windows: (hours.data?.data ?? []).map((window) => ({
            weekday: window.weekday,
            opens_at: window.opens_at.slice(0, 5),
            closes_at: window.closes_at.slice(0, 5),
          })),
        }),
      }),
    onSuccess: () => client.invalidateQueries({ queryKey: ["hours"] }),
  });
  return (
    <Card title="Horaires">
      <ul className="mb-3 text-sm">
        {(hours.data?.data ?? []).map((window) => (
          <li key={`${window.weekday}-${window.opens_at}`}>
            Jour {window.weekday} · {window.opens_at.slice(0, 5)}–{window.closes_at.slice(0, 5)}
          </li>
        ))}
      </ul>
      <Button onClick={() => save.mutate()}>Enregistrer</Button>
    </Card>
  );
}

function TechniquesPanel() {
  const techniques = useQuery({ queryKey: ["techniques"], queryFn: () => api<Page<Technique>>("/api/v1/techniques") });
  return (
    <Card title="Techniques">
      <ul className="text-sm">{techniques.data?.data.map((item) => <li key={item.id}>{item.name}</li>)}</ul>
    </Card>
  );
}

function PlansPanel() {
  const plans = useQuery({ queryKey: ["plans"], queryFn: () => api<Page<PackagePlan>>("/api/v1/package-plans") });
  return (
    <Card title="Tarifs">
      <ul className="text-sm">
        {plans.data?.data.map((plan) => (
          <li key={plan.id}>{plan.name} · {plan.price_mad} MAD · {plan.sessions_included} séances</li>
        ))}
      </ul>
    </Card>
  );
}

function ServicesPanel() {
  const services = useQuery({ queryKey: ["services"], queryFn: () => api<Page<ServiceItem>>("/api/v1/services") });
  return (
    <Card title="Services">
      <ul className="text-sm">{services.data?.data.map((service) => <li key={service.id}>{service.name}</li>)}</ul>
    </Card>
  );
}

function AuditPanel() {
  const logs = useQuery({ queryKey: ["audit"], queryFn: () => api<Page<ActivityLog>>("/api/v1/activity-logs") });
  return (
    <Card title="Journal">
      <ul className="grid gap-1 text-sm">
        {logs.data?.data.map((log) => (
          <li key={log.id}>
            {formatDateTime(log.created_at)} · {log.user?.name ?? "—"} · {log.action}
            {log.athlete_id ? ` · athlète ${log.athlete_id}` : ""}
          </li>
        ))}
      </ul>
    </Card>
  );
}

function TwoFactorPanel() {
  const { t } = useTranslation();
  const [setup, setSetup] = useState<{ secret: string; otpauth_url: string } | null>(null);
  const [codes, setCodes] = useState<string[] | null>(null);
  const [code, setCode] = useState("");
  return (
    <Card title={t("settings.twoFactor")}>
      <Button
        onClick={() => {
          void api<{ data: { secret: string; otpauth_url: string } }>("/api/v1/two-factor/setup", { method: "POST" }).then((response) => setSetup(response.data));
        }}
      >
        Générer un secret
      </Button>
      {setup ? (
        <div className="mt-3 grid gap-2 text-sm">
          <p className="break-all">{setup.otpauth_url}</p>
          <input className={inputClass} value={code} onChange={(event) => setCode(event.target.value)} placeholder="Code" />
          <Button
            onClick={() => {
              void api<{ data: { recovery_codes: string[] } }>("/api/v1/two-factor/confirm", {
                method: "POST",
                body: JSON.stringify({ code }),
              }).then((response) => setCodes(response.data.recovery_codes));
            }}
          >
            Confirmer
          </Button>
        </div>
      ) : null}
      {codes ? <ul className="mt-3 text-sm">{codes.map((item) => <li key={item}>{item}</li>)}</ul> : null}
    </Card>
  );
}
