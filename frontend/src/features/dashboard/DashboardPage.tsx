import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from "recharts";
import { Card } from "../../components/ui";
import { api } from "../../lib/api";
import { useAuth } from "../../lib/auth";
import { formatDateTime, formatMad, formatPercent, statusLabel } from "../../lib/format";
import type { DashboardData } from "../../lib/types";

export function DashboardPage() {
  const { t } = useTranslation();
  const { can } = useAuth();
  const query = useQuery({
    queryKey: ["dashboard"],
    queryFn: () => api<{ data: DashboardData }>("/api/v1/dashboard"),
  });
  const data = query.data?.data;

  if (!data) {
    return <p className="text-sm text-[var(--muted)]">{t("common.loading")}</p>;
  }

  const stats = [
    [t("dashboard.appointments"), String(data.today_count)],
    [t("dashboard.sessions"), String(data.month_sessions_count)],
    [t("dashboard.absence"), formatPercent(data.no_show_rate)],
    [t("dashboard.newcomers"), String(data.new_athletes_count)],
    [t("dashboard.retention"), formatPercent(data.retention_rate)],
  ];

  return (
    <div className="grid gap-4">
      <h1 className="text-2xl font-semibold">{t("dashboard.title")}</h1>
      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        {stats.map(([label, value]) => (
          <Card key={label}>
            <div className="text-2xl font-semibold">{value}</div>
            <div className="text-sm text-[var(--muted)]">{label}</div>
          </Card>
        ))}
      </div>
      {can("dashboard.view_revenue") && data.revenue ? (
        <Card title={t("dashboard.revenue")}>
          <div className="mb-3 text-2xl font-semibold">{formatMad(data.revenue.total)}</div>
          <ul className="grid gap-1 text-sm">
            {data.revenue.by_service.map((row) => (
              <li key={row.service_id} className="flex justify-between gap-3">
                <span>{row.name}</span>
                <span>{formatMad(row.total)}</span>
              </li>
            ))}
          </ul>
        </Card>
      ) : null}
      <Card title={t("dashboard.occupancy")}>
        <div className="h-64">
          <ResponsiveContainer width="100%" height="100%">
            <BarChart data={data.occupancy.map((row) => ({ name: row.name, minutes: row.booked_minutes }))}>
              <CartesianGrid stroke="var(--line)" vertical={false} />
              <XAxis dataKey="name" tick={{ fill: "var(--muted)", fontSize: 12 }} />
              <YAxis tick={{ fill: "var(--muted)", fontSize: 12 }} />
              <Tooltip />
              <Bar dataKey="minutes" name={t("dashboard.minutes")} fill="var(--brand)" radius={6} />
            </BarChart>
          </ResponsiveContainer>
        </div>
      </Card>
      <Card title={t("dashboard.appointments")}>
        <ul className="grid gap-2">
          {data.today_appointments.length === 0 ? <li className="text-sm text-[var(--muted)]">{t("common.empty")}</li> : null}
          {data.today_appointments.map((appointment) => (
            <li key={appointment.id} className="flex flex-wrap items-center justify-between gap-2 text-sm">
              <span>
                {formatDateTime(appointment.starts_at)} · {appointment.athlete?.full_name} · {appointment.resource?.name}
              </span>
              <span className="text-[var(--muted)]">{statusLabel(appointment.status)}</span>
            </li>
          ))}
        </ul>
      </Card>
    </div>
  );
}
