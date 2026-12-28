import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { Card } from "../../components/ui";
import { api } from "../../lib/api";
import { formatDate, formatMad, packageStatusLabel } from "../../lib/format";
import type { AthletePackage, PackagePlan, Page } from "../../lib/types";

export function PackagesPage() {
  const { t } = useTranslation();
  const plans = useQuery({
    queryKey: ["plans"],
    queryFn: () => api<Page<PackagePlan>>("/api/v1/package-plans"),
  });
  const sold = useQuery({
    queryKey: ["packages", "all"],
    queryFn: () => api<Page<AthletePackage>>("/api/v1/athlete-packages"),
  });

  return (
    <div className="grid gap-4">
      <h1 className="text-2xl font-semibold">{t("packages.title")}</h1>
      <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
        {plans.data?.data.map((plan) => (
          <Card key={plan.id} title={plan.name}>
            <p className="text-sm text-[var(--muted)]">
              {plan.sessions_included} séances · {plan.validity_days} jours · {formatMad(plan.price_mad)}
            </p>
          </Card>
        ))}
      </div>
      <Card title="Forfaits vendus">
        <ul className="grid gap-2 text-sm">
          {sold.data?.data.map((item) => (
            <li key={item.id} className="flex flex-wrap justify-between gap-2">
              <span>{item.athlete?.full_name} · {item.plan?.name}</span>
              <span>
                {item.sessions_remaining}/{item.sessions_total} · {formatDate(item.expires_at)} · {packageStatusLabel(item.status)}
              </span>
            </li>
          ))}
        </ul>
      </Card>
    </div>
  );
}
