import { zodResolver } from "@hookform/resolvers/zod";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { useState } from "react";
import { useForm } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { z } from "zod";
import { Button, Card, Field, Modal, inputClass } from "../../components/ui";
import { api } from "../../lib/api";
import { useAuth } from "../../lib/auth";
import { formatDateTime, formatMad, methodLabel } from "../../lib/format";
import type { Athlete, Page, Payment, ServiceItem } from "../../lib/types";

const schema = z.object({
  athlete_id: z.string().min(1),
  service_id: z.string().min(1),
  amount_mad: z.number().min(0),
  method: z.enum(["cash", "card", "transfer"]),
  paid_at: z.string().min(1),
  notes: z.string().optional(),
});

type FormValues = z.infer<typeof schema>;

export function PaymentsPage() {
  const { t } = useTranslation();
  const { can } = useAuth();
  const client = useQueryClient();
  const [open, setOpen] = useState(false);
  const payments = useQuery({
    queryKey: ["payments", "list"],
    queryFn: () => api<Page<Payment>>("/api/v1/payments"),
  });
  const athletes = useQuery({
    queryKey: ["athletes", "picker"],
    enabled: open,
    queryFn: () => api<Page<Athlete>>("/api/v1/athletes?page=1"),
  });
  const services = useQuery({
    queryKey: ["services"],
    enabled: open,
    queryFn: () => api<Page<ServiceItem>>("/api/v1/services"),
  });
  const form = useForm<FormValues>({
    resolver: zodResolver(schema),
    defaultValues: {
      athlete_id: "",
      service_id: "",
      amount_mad: 0,
      method: "cash",
      paid_at: new Date().toISOString().slice(0, 16),
      notes: "",
    },
  });

  return (
    <div className="grid gap-4">
      <div className="flex items-center justify-between gap-3">
        <h1 className="text-2xl font-semibold">{t("payments.title")}</h1>
        {can("payments.create") ? <Button onClick={() => setOpen(true)}>{t("payments.new")}</Button> : null}
      </div>
      <Card>
        <ul className="grid gap-2 text-sm">
          {payments.data?.data.map((payment) => (
            <li key={payment.id} className="flex flex-wrap justify-between gap-2 border-b border-[var(--line)] py-2">
              <span>
                {payment.receipt_number} · {payment.athlete?.full_name} · {payment.service?.name} · {methodLabel(payment.method)}
              </span>
              <span>
                {formatMad(payment.amount_mad)} · {formatDateTime(payment.paid_at)}
              </span>
            </li>
          ))}
        </ul>
      </Card>
      {open ? (
        <Modal title={t("payments.new")} onClose={() => setOpen(false)}>
          <form
            className="grid gap-3"
            onSubmit={form.handleSubmit(async (values) => {
              await api("/api/v1/payments", {
                method: "POST",
                body: JSON.stringify({
                  ...values,
                  athlete_id: Number(values.athlete_id),
                  service_id: Number(values.service_id),
                  notes: values.notes || null,
                }),
              });
              await client.invalidateQueries({ queryKey: ["payments"] });
              setOpen(false);
            })}
          >
            <Field label="Athlète">
              <select className={inputClass} {...form.register("athlete_id")}>
                <option value="">Choisir</option>
                {athletes.data?.data.map((athlete) => (
                  <option key={athlete.id} value={athlete.id}>{athlete.full_name}</option>
                ))}
              </select>
            </Field>
            <Field label="Service">
              <select className={inputClass} {...form.register("service_id")}>
                <option value="">Choisir</option>
                {services.data?.data.map((service) => (
                  <option key={service.id} value={service.id}>{service.name}</option>
                ))}
              </select>
            </Field>
            <Field label="Montant">
              <input className={inputClass} type="number" step="0.01" {...form.register("amount_mad", { valueAsNumber: true })} />
            </Field>
            <Field label="Mode">
              <select className={inputClass} {...form.register("method")}>
                <option value="cash">Espèces</option>
                <option value="card">Carte</option>
                <option value="transfer">Virement</option>
              </select>
            </Field>
            <Field label="Date">
              <input className={inputClass} type="datetime-local" {...form.register("paid_at")} />
            </Field>
            <Button type="submit">{t("common.save")}</Button>
          </form>
        </Modal>
      ) : null}
    </div>
  );
}
