import { zodResolver } from "@hookform/resolvers/zod";
import { useState } from "react";
import { useForm } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { Navigate } from "react-router-dom";
import { z } from "zod";
import { Button, ErrorText, Field, inputClass } from "../../components/ui";
import { ApiError, api } from "../../lib/api";
import { useAuth } from "../../lib/auth";
import type { AuthUser } from "../../lib/types";

const schema = z.object({
  email: z.email(),
  password: z.string().min(1),
  one_time_password: z.string().optional(),
});

type FormValues = z.infer<typeof schema>;

export function LoginPage() {
  const { t } = useTranslation();
  const { user, ready, setUser } = useAuth();
  const [needsCode, setNeedsCode] = useState(false);
  const [message, setMessage] = useState<string | null>(null);
  const form = useForm<FormValues>({
    resolver: zodResolver(schema),
    defaultValues: { email: "", password: "", one_time_password: "" },
  });

  if (ready && user) {
    return <Navigate to="/" replace />;
  }

  return (
    <div className="grid min-h-screen place-items-center p-4">
      <form
        className="grid w-full max-w-md gap-4 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-6"
        onSubmit={form.handleSubmit(async (values) => {
          setMessage(null);
          try {
            const response = await api<{ data: AuthUser }>("/api/v1/login", {
              method: "POST",
              body: JSON.stringify(values),
            });
            setUser(response.data);
          } catch (error) {
            if (error instanceof ApiError && error.code === "two_factor_required") {
              setNeedsCode(true);
              setMessage(t("login.twoFactor"));
              return;
            }
            setMessage(error instanceof ApiError ? error.message : "Erreur");
          }
        })}
      >
        <div>
          <div className="mb-2 grid h-12 w-12 place-items-center rounded-xl bg-[var(--brand)] font-bold text-[var(--brand-ink)]">
            HB
          </div>
          <h1 className="text-2xl font-semibold">{t("login.title")}</h1>
          <p className="text-sm text-[var(--muted)]">{t("login.subtitle")}</p>
        </div>
        <Field label={t("login.email")} error={form.formState.errors.email?.message}>
          <input className={inputClass} type="email" autoComplete="username" {...form.register("email")} />
        </Field>
        <Field label={t("login.password")} error={form.formState.errors.password?.message}>
          <input className={inputClass} type="password" autoComplete="current-password" {...form.register("password")} />
        </Field>
        {needsCode ? (
          <Field label={t("login.code")} error={form.formState.errors.one_time_password?.message}>
            <input className={inputClass} inputMode="numeric" {...form.register("one_time_password")} />
          </Field>
        ) : null}
        {message ? <ErrorText>{message}</ErrorText> : null}
        <Button type="submit" disabled={form.formState.isSubmitting}>
          {t("login.submit")}
        </Button>
      </form>
    </div>
  );
}
