import { zodResolver } from "@hookform/resolvers/zod";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { useForm } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { z } from "zod";
import { Button, ErrorText, Field, Modal, inputClass } from "../../components/ui";
import { ApiError, api } from "../../lib/api";
import { useAuth } from "../../lib/auth";
import type { AthletePackage, Page, Practitioner, Technique } from "../../lib/types";

const schema = z.object({
  practitioner_id: z.string().min(1),
  athlete_package_id: z.string().min(1),
  technique_id: z.string().min(1),
  treated_area: z.string().min(1),
  vas_before: z.number().min(0).max(10),
  vas_after: z.number().min(0).max(10),
  notes: z.string().optional(),
  performed_at: z.string().min(1),
});

type FormValues = z.infer<typeof schema>;

export function SessionDialog({ athleteId, onClose }: { athleteId: number; onClose: () => void }) {
  const { t } = useTranslation();
  const { user } = useAuth();
  const client = useQueryClient();
  const packages = useQuery({
    queryKey: ["packages", athleteId, "active"],
    queryFn: () => api<Page<AthletePackage>>(`/api/v1/athlete-packages?athlete_id=${athleteId}&status=active`),
  });
  const techniques = useQuery({
    queryKey: ["techniques"],
    queryFn: () => api<Page<Technique>>("/api/v1/techniques"),
  });
  const practitioners = useQuery({
    queryKey: ["practitioners"],
    queryFn: () => api<{ data: Practitioner[] }>("/api/v1/practitioners"),
  });
  const form = useForm<FormValues>({
    resolver: zodResolver(schema),
    defaultValues: {
      practitioner_id: String(user?.practitioner_profile ? user.id : ""),
      athlete_package_id: "",
      technique_id: "",
      treated_area: "",
      vas_before: 0,
      vas_after: 0,
      notes: "",
      performed_at: new Date().toISOString().slice(0, 16),
    },
  });

  return (
    <Modal title={t("sessions.new")} onClose={onClose}>
      <form
        className="grid gap-3"
        onSubmit={form.handleSubmit(async (values) => {
          try {
            await api("/api/v1/care-sessions", {
              method: "POST",
              body: JSON.stringify({
                athlete_id: athleteId,
                practitioner_id: Number(values.practitioner_id),
                athlete_package_id: Number(values.athlete_package_id),
                technique_id: Number(values.technique_id),
                treated_area: values.treated_area,
                vas_before: values.vas_before,
                vas_after: values.vas_after,
                notes: values.notes || null,
                performed_at: values.performed_at,
              }),
            });
            await client.invalidateQueries({ queryKey: ["sessions", String(athleteId)] });
            await client.invalidateQueries({ queryKey: ["packages", String(athleteId)] });
            onClose();
          } catch (error) {
            form.setError("root", { message: error instanceof ApiError ? error.message : "Erreur" });
          }
        })}
      >
        <Field label="Praticien">
          <select className={inputClass} {...form.register("practitioner_id")}>
            <option value="">Choisir</option>
            {practitioners.data?.data.map((person) => (
              <option key={person.id} value={person.id}>{person.name}</option>
            ))}
          </select>
        </Field>
        <Field label="Forfait">
          <select className={inputClass} {...form.register("athlete_package_id")}>
            <option value="">Choisir</option>
            {packages.data?.data.map((item) => (
              <option key={item.id} value={item.id}>
                {item.plan?.name} · {item.sessions_remaining} restantes
              </option>
            ))}
          </select>
        </Field>
        <Field label="Technique">
          <select className={inputClass} {...form.register("technique_id")}>
            <option value="">Choisir</option>
            {techniques.data?.data.filter((item) => item.is_active).map((item) => (
              <option key={item.id} value={item.id}>{item.name}</option>
            ))}
          </select>
        </Field>
        <Field label="Zone traitée">
          <input className={inputClass} {...form.register("treated_area")} />
        </Field>
        <div className="grid grid-cols-2 gap-3">
          <Field label="EVA avant">
            <input className={inputClass} type="number" min={0} max={10} {...form.register("vas_before", { valueAsNumber: true })} />
          </Field>
          <Field label="EVA après">
            <input className={inputClass} type="number" min={0} max={10} {...form.register("vas_after", { valueAsNumber: true })} />
          </Field>
        </div>
        <Field label="Notes">
          <textarea className={inputClass} rows={3} {...form.register("notes")} />
        </Field>
        <Field label="Date">
          <input className={inputClass} type="datetime-local" {...form.register("performed_at")} />
        </Field>
        {form.formState.errors.root ? <ErrorText>{form.formState.errors.root.message}</ErrorText> : null}
        <Button type="submit">{t("common.save")}</Button>
      </form>
    </Modal>
  );
}
