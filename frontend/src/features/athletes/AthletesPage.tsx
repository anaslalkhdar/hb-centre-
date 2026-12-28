import { useQuery } from "@tanstack/react-query";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { Link } from "react-router-dom";
import { Button } from "../../components/ui";
import { api } from "../../lib/api";
import { useAuth } from "../../lib/auth";
import { levelLabel } from "../../lib/format";
import type { Athlete, Page } from "../../lib/types";

export function AthletesPage() {
  const { t } = useTranslation();
  const { can } = useAuth();
  const [search, setSearch] = useState("");
  const [page, setPage] = useState(1);
  const query = useQuery({
    queryKey: ["athletes", search, page],
    queryFn: () =>
      api<Page<Athlete>>(`/api/v1/athletes?search=${encodeURIComponent(search)}&page=${page}`),
  });

  return (
    <div className="grid gap-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-2xl font-semibold">{t("athletes.title")}</h1>
        {can("athletes.create") ? (
          <Button to="/athletes/new">{t("athletes.new")}</Button>
        ) : null}
      </div>
      <input
        className="max-w-md rounded-lg border border-[var(--line)] bg-[var(--card)] px-3 py-2 text-sm"
        placeholder={t("common.search")}
        value={search}
        onChange={(event) => {
          setSearch(event.target.value);
          setPage(1);
        }}
      />
      <div className="overflow-x-auto rounded-2xl border border-[var(--line)] bg-[var(--card)]">
        <table className="w-full min-w-[640px] text-left text-sm">
          <thead className="text-[var(--muted)]">
            <tr>
              <th className="px-3 py-2 font-medium">Nom</th>
              <th className="px-3 py-2 font-medium">Téléphone</th>
              <th className="px-3 py-2 font-medium">Sport</th>
              <th className="px-3 py-2 font-medium">Niveau</th>
              <th className="px-3 py-2 font-medium">Club</th>
            </tr>
          </thead>
          <tbody>
            {query.data?.data.map((athlete) => (
              <tr key={athlete.id} className="border-t border-[var(--line)]">
                <td className="px-3 py-2">
                  <Link className="font-medium" to={`/athletes/${athlete.id}`}>
                    {athlete.full_name}
                  </Link>
                </td>
                <td className="px-3 py-2">{athlete.phone}</td>
                <td className="px-3 py-2">{athlete.sport}</td>
                <td className="px-3 py-2">{levelLabel(athlete.level)}</td>
                <td className="px-3 py-2">{athlete.club}</td>
              </tr>
            ))}
          </tbody>
        </table>
        {query.data?.data.length === 0 ? <p className="p-4 text-sm text-[var(--muted)]">{t("common.empty")}</p> : null}
      </div>
      <div className="flex gap-2">
        <Button tone="ghost" disabled={page <= 1} onClick={() => setPage((value) => value - 1)}>
          {t("common.previous")}
        </Button>
        <Button
          tone="ghost"
          disabled={page >= (query.data?.meta?.last_page ?? 1)}
          onClick={() => setPage((value) => value + 1)}
        >
          {t("common.next")}
        </Button>
      </div>
    </div>
  );
}
