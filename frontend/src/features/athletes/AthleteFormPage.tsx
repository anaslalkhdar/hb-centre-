import { zodResolver } from "@hookform/resolvers/zod";
import { useQuery } from "@tanstack/react-query";
import { useForm } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { useNavigate, useParams } from "react-router-dom";
import { z } from "zod";
import { Button, Field, inputClass } from "../../components/ui";
import { api } from "../../lib/api";
import { useAuth } from "../../lib/auth";
import type { Athlete } from "../../lib/types";

const schema = z.object({
  first_name: z.string().min(1),
  last_name: z.string().min(1),
  phone: z.string().min(8),
  email: z.string().optional(),
  gender: z.enum(["male", "female", "other"]),
  birth_date: z.string().min(1),
  weight_kg: z.string().optional(),
  height_cm: z.string().optional(),
  sport: z.string().optional(),
  level: z.enum(["amateur", "prospect", "professional"]),
  club: z.string().optional(),
  goal: z.string().optional(),
  booking_source: z.enum(["walk_in", "phone", "instagram", "referral", "website", "other"]),
  medical_history: z.string().optional(),
  current_injury: z.string().optional(),
  clinical_notes: z.string().optional(),
});

type FormValues = z.infer<typeof schema>;

const empty: FormValues = {
  first_name: "",
  last_name: "",
  phone: "",
  email: "",
  gender: "male",
  birth_date: "",
  weight_kg: "",
  height_cm: "",
  sport: "",
  level: "amateur",
  club: "",
  goal: "",
  booking_source: "phone",
  medical_history: "",
  current_injury: "",
  clinical_notes: "",
};

export function AthleteFormPage() {
  const { t } = useTranslation();
  const { can } = useAuth();
  const navigate = useNavigate();
  const { id } = useParams();
  const existing = useQuery({
    queryKey: ["athlete", id],
    enabled: Boolean(id),
    queryFn: () => api<{ data: Athlete }>(`/api/v1/athletes/${id}`),
  });
  const athlete = existing.data?.data;
  const form = useForm<FormValues>({
    resolver: zodResolver(schema),
    values: athlete
      ? {
          ...empty,
          ...athlete,
          email: athlete.email ?? "",
          weight_kg: athlete.weight_kg?.toString() ?? "",
          height_cm: athlete.height_cm?.toString() ?? "",
          sport: athlete.sport ?? "",
          club: athlete.club ?? "",
          goal: athlete.goal ?? "",
          medical_history: athlete.medical_history ?? "",
          current_injury: athlete.current_injury ?? "",
          clinical_notes: athlete.clinical_notes ?? "",
        }
      : empty,
  });

  return (
    <form
      className="mx-auto grid max-w-3xl gap-4"
      onSubmit={form.handleSubmit(async (values) => {
        const payload = {
          ...values,
          email: values.email || null,
          weight_kg: values.weight_kg ? Number(values.weight_kg) : null,
          height_cm: values.height_cm ? Number(values.height_cm) : null,
          sport: values.sport || null,
          club: values.club || null,
          goal: values.goal || null,
          medical_history: values.medical_history || null,
          current_injury: values.current_injury || null,
          clinical_notes: values.clinical_notes || null,
        };
        const response = await api<{ data: Athlete }>(id ? `/api/v1/athletes/${id}` : "/api/v1/athletes", {
          method: id ? "PUT" : "POST",
          body: JSON.stringify(payload),
        });
        navigate(`/athletes/${response.data.id}`);
      })}
    >
      <h1 className="text-2xl font-semibold">{id ? t("common.edit") : t("athletes.new")}</h1>
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label="Prénom" error={form.formState.errors.first_name?.message}>
          <input className={inputClass} {...form.register("first_name")} />
        </Field>
        <Field label="Nom" error={form.formState.errors.last_name?.message}>
          <input className={inputClass} {...form.register("last_name")} />
        </Field>
        <Field label="Téléphone" error={form.formState.errors.phone?.message}>
          <input className={inputClass} {...form.register("phone")} />
        </Field>
        <Field label="E-mail">
          <input className={inputClass} {...form.register("email")} />
        </Field>
        <Field label="Genre">
          <select className={inputClass} {...form.register("gender")}>
            <option value="male">Homme</option>
            <option value="female">Femme</option>
            <option value="other">Autre</option>
          </select>
        </Field>
        <Field label="Date de naissance">
          <input className={inputClass} type="date" {...form.register("birth_date")} />
        </Field>
        <Field label="Poids (kg)">
          <input className={inputClass} {...form.register("weight_kg")} />
        </Field>
        <Field label="Taille (cm)">
          <input className={inputClass} {...form.register("height_cm")} />
        </Field>
        <Field label="Sport">
          <input className={inputClass} {...form.register("sport")} />
        </Field>
        <Field label="Niveau">
          <select className={inputClass} {...form.register("level")}>
            <option value="amateur">Amateur</option>
            <option value="prospect">Espoir</option>
            <option value="professional">Pro</option>
          </select>
        </Field>
        <Field label="Club">
          <input className={inputClass} {...form.register("club")} />
        </Field>
        <Field label="Source">
          <select className={inputClass} {...form.register("booking_source")}>
            <option value="walk_in">Sur place</option>
            <option value="phone">Téléphone</option>
            <option value="instagram">Instagram</option>
            <option value="referral">Recommandation</option>
            <option value="website">Site web</option>
            <option value="other">Autre</option>
          </select>
        </Field>
      </div>
      <Field label="Objectif">
        <textarea className={inputClass} rows={3} {...form.register("goal")} />
      </Field>
      {can("athletes.update_medical") ? (
        <div className="grid gap-3">
          <h2 className="font-semibold">{t("athletes.medical")}</h2>
          <Field label="Antécédents">
            <textarea className={inputClass} rows={3} {...form.register("medical_history")} />
          </Field>
          <Field label="Blessure en cours">
            <textarea className={inputClass} rows={3} {...form.register("current_injury")} />
          </Field>
          <Field label="Notes cliniques">
            <textarea className={inputClass} rows={3} {...form.register("clinical_notes")} />
          </Field>
        </div>
      ) : null}
      <Button type="submit" disabled={form.formState.isSubmitting}>
        {t("common.save")}
      </Button>
    </form>
  );
}
