import { zodResolver } from "@hookform/resolvers/zod";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { useForm } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { z } from "zod";
import { Button, ErrorText, Field, Modal, inputClass } from "../../components/ui";
import { ApiError, api } from "../../lib/api";
import { formatMad } from "../../lib/format";
import type { PackagePlan, Page } from "../../lib/types";

const schema = z.object({
  package_plan_id: z.string().min(1),
  price_paid_mad: z.number().min(0),
  method: z.enum(["cash", "card", "transfer"]),
  paid_at: z.string().min(1),
});

type FormValues = z.infer<typeof schema>;

export function SellPackageDialog({ athleteId, onClose }: { athleteId: number; onClose: () => void }) {
  const { t } = useTranslation();
  const client = useQueryClient();
  const plans = useQuery({
    queryKey: ["plans"],
    queryFn: () => api<Page<PackagePlan>>("/api/v1/package-plans"),
  });
  const form = useForm<FormValues>({
    resolver: zodResolver(schema),
    defaultValues: {
      package_plan_id: "",
      price_paid_mad: 0,
      method: "cash",
      paid_at: new Date().toISOString().slice(0, 16),
    },
  });

  return (
    <Modal title={t("packages.sell")} onClose={onClose}>
      <form
        className="grid gap-3"
        onSubmit={form.handleSubmit(async (values) => {
          try {
            await api("/api/v1/athlete-packages", {
              method: "POST",
              body: JSON.stringify({
                athlete_id: athleteId,
                package_plan_id: Number(values.package_plan_id),
                price_paid_mad: values.price_paid_mad,
                method: values.method,
                paid_at: values.paid_at,
              }),
            });
            await client.invalidateQueries({ queryKey: ["packages"] });
            await client.invalidateQueries({ queryKey: ["payments"] });
            onClose();
          } catch (error) {
            form.setError("root", { message: error instanceof ApiError ? error.message : "Erreur" });
          }
        })}
      >
        <Field label="Forfait">
          <select
            className={inputClass}
            {...form.register("package_plan_id", {
              onChange: (event) => {
                const plan = plans.data?.data.find((item) => String(item.id) === event.target.value);
                if (plan) {
                  form.setValue("price_paid_mad", plan.price_mad);
                }
              },
            })}
          >
            <option value="">Choisir</option>
            {plans.data?.data.filter((plan) => plan.is_active).map((plan) => (
              <option key={plan.id} value={plan.id}>
                {plan.name} · {formatMad(plan.price_mad)}
              </option>
            ))}
          </select>
        </Field>
        <Field label="Montant encaissé (MAD)">
          <input className={inputClass} type="number" step="0.01" {...form.register("price_paid_mad", { valueAsNumber: true })} />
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
        {form.formState.errors.root ? <ErrorText>{form.formState.errors.root.message}</ErrorText> : null}
        <Button type="submit">{t("common.save")}</Button>
      </form>
    </Modal>
  );
}
