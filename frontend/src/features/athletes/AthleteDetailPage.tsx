import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { useParams } from "react-router-dom";
import { Badge, Button, Card } from "../../components/ui";
import { SessionDialog } from "../sessions/SessionDialog";
import { SellPackageDialog } from "../packages/SellPackageDialog";
import { api } from "../../lib/api";
import { useAuth } from "../../lib/auth";
import {
  formatDate,
  formatMad,
  genderLabel,
  levelLabel,
  methodLabel,
  packageStatusLabel,
  sourceLabel,
} from "../../lib/format";
import type { Athlete, AthletePackage, CareSession, Page, Payment } from "../../lib/types";

export function AthleteDetailPage() {
  const { t } = useTranslation();
  const { id } = useParams();
  const { can } = useAuth();
  const client = useQueryClient();
  const [sessionOpen, setSessionOpen] = useState(false);
  const [sellOpen, setSellOpen] = useState(false);
  const athlete = useQuery({
    queryKey: ["athlete", id],
    queryFn: () => api<{ data: Athlete }>(`/api/v1/athletes/${id}`),
  });
  const packages = useQuery({
    queryKey: ["packages", id],
    queryFn: () => api<Page<AthletePackage>>(`/api/v1/athlete-packages?athlete_id=${id}`),
  });
  const sessions = useQuery({
    queryKey: ["sessions", id],
    enabled: can("care_sessions.view"),
    queryFn: () => api<Page<CareSession>>(`/api/v1/care-sessions?athlete_id=${id}`),
  });
  const payments = useQuery({
    queryKey: ["payments", id],
    enabled: can("payments.view"),
    queryFn: () => api<Page<Payment>>(`/api/v1/payments?athlete_id=${id}`),
  });
  const remove = useMutation({
    mutationFn: () => api(`/api/v1/athletes/${id}`, { method: "DELETE" }),
    onSuccess: () => client.invalidateQueries({ queryKey: ["athletes"] }),
  });
  const file = athlete.data?.data;
  if (!file) {
    return <p className="text-sm text-[var(--muted)]">{t("common.loading")}</p>;
  }

  return (
    <div className="grid gap-4">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold">{file.full_name}</h1>
          <p className="text-sm text-[var(--muted)]">
            {file.age} ans · {genderLabel(file.gender)} · {file.phone}
          </p>
        </div>
        <div className="flex flex-wrap gap-2">
          {can("athletes.update") ? (
            <Button tone="ghost" to={`/athletes/${file.id}/edit`}>{t("common.edit")}</Button>
          ) : null}
          {can("care_sessions.create") ? <Button onClick={() => setSessionOpen(true)}>{t("sessions.new")}</Button> : null}
          {can("athlete_packages.sell") ? <Button onClick={() => setSellOpen(true)}>{t("packages.sell")}</Button> : null}
          {can("athletes.export") ? (
            <a href={`/api/v1/athletes/${file.id}/export`} className="rounded-lg border border-[var(--line)] px-3 py-2 text-sm">
              Export
            </a>
          ) : null}
        </div>
      </div>
      <div className="grid gap-3 md:grid-cols-2">
        <Card title={t("athletes.file")}>
          <dl className="grid grid-cols-2 gap-2 text-sm">
            <dt className="text-[var(--muted)]">Sport</dt>
            <dd>{file.sport ?? "—"}</dd>
            <dt className="text-[var(--muted)]">Niveau</dt>
            <dd>{levelLabel(file.level)}</dd>
            <dt className="text-[var(--muted)]">Club</dt>
            <dd>{file.club ?? "—"}</dd>
            <dt className="text-[var(--muted)]">Naissance</dt>
            <dd>{formatDate(file.birth_date)}</dd>
            <dt className="text-[var(--muted)]">Poids / taille</dt>
            <dd>
              {file.weight_kg ?? "—"} kg · {file.height_cm ?? "—"} cm
            </dd>
            <dt className="text-[var(--muted)]">Source</dt>
            <dd>{sourceLabel(file.booking_source)}</dd>
          </dl>
          {file.goal ? <p className="mt-3 text-sm">{file.goal}</p> : null}
        </Card>
        <Card title={t("athletes.medical")}>
          {can("athletes.view_medical") ? (
            <div className="grid gap-2 text-sm">
              <p><span className="text-[var(--muted)]">Antécédents. </span>{file.medical_history ?? "—"}</p>
              <p><span className="text-[var(--muted)]">Blessure. </span>{file.current_injury ?? "—"}</p>
              <p><span className="text-[var(--muted)]">Notes. </span>{file.clinical_notes ?? "—"}</p>
            </div>
          ) : (
            <p className="text-sm text-[var(--muted)]">{t("athletes.hidden")}</p>
          )}
        </Card>
      </div>
      <Card title={t("packages.title")}>
        <ul className="grid gap-2 text-sm">
          {packages.data?.data.map((item) => (
            <li key={item.id} className="flex flex-wrap items-center justify-between gap-2">
              <span>{item.plan?.name}</span>
              <span>
                {item.sessions_remaining}/{item.sessions_total} · {formatDate(item.expires_at)}
              </span>
              <Badge>{packageStatusLabel(item.status)}</Badge>
            </li>
          ))}
        </ul>
      </Card>
      {can("care_sessions.view") ? (
        <Card title="Séances">
          <ul className="grid gap-2 text-sm">
            {sessions.data?.data.map((session) => (
              <li key={session.id}>
                {formatDate(session.performed_at)} · {session.technique?.name} · {session.treated_area} · EVA {session.vas_before} → {session.vas_after}
              </li>
            ))}
          </ul>
        </Card>
      ) : null}
      {can("payments.view") ? (
        <Card title={t("payments.title")}>
          <ul className="grid gap-2 text-sm">
            {payments.data?.data.map((payment) => (
              <li key={payment.id} className="flex justify-between gap-3">
                <span>{payment.receipt_number} · {methodLabel(payment.method)} · {payment.service?.name}</span>
                <span>{formatMad(payment.amount_mad)}</span>
              </li>
            ))}
          </ul>
        </Card>
      ) : null}
      {can("athletes.delete") ? (
        <Button tone="danger" disabled={remove.isPending} onClick={() => remove.mutate()}>
          Archiver
        </Button>
      ) : null}
      {sessionOpen ? <SessionDialog athleteId={file.id} onClose={() => setSessionOpen(false)} /> : null}
      {sellOpen ? <SellPackageDialog athleteId={file.id} onClose={() => setSellOpen(false)} /> : null}
    </div>
  );
}
