import { zodResolver } from "@hookform/resolvers/zod";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { useMemo, useState } from "react";
import { useForm } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { z } from "zod";
import { Button, ErrorText, Field, Modal, inputClass } from "../../components/ui";
import { ApiError, api } from "../../lib/api";
import { centerToday, dayKey, formatTime, statusLabel, toCenterInput, whatsAppUrl } from "../../lib/format";
import type { Appointment, Athlete, HourWindow, Page, Practitioner, Room } from "../../lib/types";

const schema = z.object({
  athlete_id: z.string().min(1),
  practitioner_id: z.string().min(1),
  resource_id: z.string().min(1),
  starts_at: z.string().min(1),
  ends_at: z.string().min(1),
  status: z.enum(["scheduled", "arrived", "no_show", "cancelled"]),
  notes: z.string().optional(),
});

type FormValues = z.infer<typeof schema>;

function isoWeekday(date: Date): number {
  const day = date.getDay();
  return day === 0 ? 7 : day;
}

function addDays(date: Date, days: number): Date {
  const next = new Date(date);
  next.setDate(next.getDate() + days);
  return next;
}

function startOfWeek(date: Date): Date {
  const next = new Date(date);
  const day = isoWeekday(next);
  next.setDate(next.getDate() - (day - 1));
  next.setHours(0, 0, 0, 0);
  return next;
}

export function AgendaPage() {
  const { t } = useTranslation();
  const client = useQueryClient();
  const [mode, setMode] = useState<"day" | "week">("day");
  const [cursor, setCursor] = useState(() => centerToday());
  const [editing, setEditing] = useState<Appointment | null>(null);
  const [creating, setCreating] = useState<Partial<FormValues> | null>(null);
  const range = useMemo(() => {
    if (mode === "day") {
      return { from: dayKey(cursor), to: dayKey(cursor) };
    }
    const start = startOfWeek(cursor);
    return { from: dayKey(start), to: dayKey(addDays(start, 5)) };
  }, [cursor, mode]);
  const appointments = useQuery({
    queryKey: ["appointments", range.from, range.to],
    queryFn: () => api<Page<Appointment>>(`/api/v1/appointments?from=${range.from}&to=${range.to}`),
  });
  const resources = useQuery({
    queryKey: ["resources"],
    queryFn: () => api<Page<Room>>("/api/v1/resources"),
  });
  const practitioners = useQuery({
    queryKey: ["practitioners"],
    queryFn: () => api<{ data: Practitioner[] }>("/api/v1/practitioners"),
  });
  const hours = useQuery({
    queryKey: ["hours"],
    queryFn: () => api<{ data: HourWindow[] }>("/api/v1/business-hours"),
  });
  const weekday = isoWeekday(cursor);
  const openToday = (hours.data?.data ?? []).some((window) => window.weekday === weekday);
  const rooms = (resources.data?.data ?? []).filter((room) => room.is_active);

  return (
    <div className="grid gap-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-2xl font-semibold">{t("agenda.title")}</h1>
        <div className="flex flex-wrap gap-2">
          <Button tone={mode === "day" ? "primary" : "ghost"} onClick={() => setMode("day")}>{t("agenda.day")}</Button>
          <Button tone={mode === "week" ? "primary" : "ghost"} onClick={() => setMode("week")}>{t("agenda.week")}</Button>
          <Button tone="ghost" onClick={() => setCursor((date) => addDays(date, mode === "day" ? -1 : -7))}>‹</Button>
          <Button tone="ghost" onClick={() => setCursor(new Date())}>Aujourd’hui</Button>
          <Button tone="ghost" onClick={() => setCursor((date) => addDays(date, mode === "day" ? 1 : 7))}>›</Button>
          <Button onClick={() => setCreating({ status: "scheduled", starts_at: `${dayKey(cursor)}T09:00`, ends_at: `${dayKey(cursor)}T09:45` })}>
            {t("agenda.new")}
          </Button>
        </div>
      </div>
      <p className="text-sm text-[var(--muted)]">{range.from}{range.from !== range.to ? ` → ${range.to}` : ""}</p>
      {mode === "day" && !openToday ? <p>{t("agenda.closed")}</p> : null}
      {mode === "day" ? (
        <div className="overflow-x-auto">
          <div className="grid min-w-[760px] gap-3" style={{ gridTemplateColumns: `repeat(${Math.max(rooms.length, 1)}, minmax(160px, 1fr))` }}>
            {rooms.map((room) => (
              <section key={room.id} className="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-3">
                <h2 className="mb-3 text-sm font-semibold" style={{ color: room.color }}>{room.name}</h2>
                <div className="grid gap-2">
                  {(appointments.data?.data ?? [])
                    .filter((item) => item.resource_id === room.id)
                    .map((item) => (
                      <AppointmentCard
                        key={item.id}
                        appointment={item}
                        onOpen={() => setEditing(item)}
                      />
                    ))}
                </div>
              </section>
            ))}
          </div>
        </div>
      ) : (
        <div className="grid gap-4">
          {(practitioners.data?.data ?? []).map((person) => (
            <section key={person.id} className="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-3">
              <h2 className="mb-3 text-sm font-semibold" style={{ color: person.calendar_color }}>{person.name}</h2>
              <div className="grid gap-2 md:grid-cols-6">
                {Array.from({ length: 6 }, (_, index) => {
                  const day = addDays(startOfWeek(cursor), index);
                  const key = dayKey(day);
                  const items = (appointments.data?.data ?? []).filter(
                    (item) => item.practitioner_id === person.id && item.starts_at.slice(0, 10) === key,
                  );
                  return (
                    <div key={key} className="rounded-xl border border-[var(--line)] p-2">
                      <div className="mb-2 text-xs text-[var(--muted)]">{key.slice(5)}</div>
                      {items.map((item) => (
                        <AppointmentCard key={item.id} appointment={item} onOpen={() => setEditing(item)} />
                      ))}
                    </div>
                  );
                })}
              </div>
            </section>
          ))}
        </div>
      )}
      {creating || editing ? (
        <AppointmentDialog
          initial={editing ? toForm(editing) : creating ?? undefined}
          appointmentId={editing?.id}
          onClose={() => {
            setCreating(null);
            setEditing(null);
          }}
          onSaved={() => {
            void client.invalidateQueries({ queryKey: ["appointments"] });
            void client.invalidateQueries({ queryKey: ["dashboard"] });
            setCreating(null);
            setEditing(null);
          }}
        />
      ) : null}
    </div>
  );
}

function AppointmentCard({ appointment, onOpen }: { appointment: Appointment; onOpen: () => void }) {
  const { t } = useTranslation();
  const message = t("agenda.reminder", {
    name: appointment.athlete?.first_name ?? "",
    date: appointment.starts_at.slice(0, 10),
    time: formatTime(appointment.starts_at),
    resource: appointment.resource?.name ?? "",
  });

  return (
    <div className="rounded-xl border border-[var(--line)] p-2 text-sm">
      <button type="button" className="text-left" onClick={onOpen}>
        <div className="font-medium">{formatTime(appointment.starts_at)}–{formatTime(appointment.ends_at)}</div>
        <div>{appointment.athlete?.full_name}</div>
        <div className="text-xs text-[var(--muted)]">{statusLabel(appointment.status)} · {appointment.practitioner?.name}</div>
      </button>
      {appointment.athlete?.phone ? (
        <a className="mt-1 inline-block text-xs text-[var(--brand)]" href={whatsAppUrl(appointment.athlete.phone, message)} target="_blank" rel="noreferrer">
          {t("agenda.whatsapp")}
        </a>
      ) : null}
    </div>
  );
}

function toForm(appointment: Appointment): FormValues {
  return {
    athlete_id: String(appointment.athlete_id),
    practitioner_id: String(appointment.practitioner_id),
    resource_id: String(appointment.resource_id),
    starts_at: toLocalInput(appointment.starts_at),
    ends_at: toLocalInput(appointment.ends_at),
    status: appointment.status,
    notes: appointment.notes ?? "",
  };
}

function toLocalInput(iso: string): string {
  return toCenterInput(iso);
}

function AppointmentDialog({
  initial,
  appointmentId,
  onClose,
  onSaved,
}: {
  initial?: Partial<FormValues>;
  appointmentId?: number;
  onClose: () => void;
  onSaved: () => void;
}) {
  const { t } = useTranslation();
  const athletes = useQuery({
    queryKey: ["athletes", "picker"],
    queryFn: () => api<Page<Athlete>>("/api/v1/athletes"),
  });
  const practitioners = useQuery({
    queryKey: ["practitioners"],
    queryFn: () => api<{ data: Practitioner[] }>("/api/v1/practitioners"),
  });
  const resources = useQuery({
    queryKey: ["resources"],
    queryFn: () => api<Page<Room>>("/api/v1/resources"),
  });
  const form = useForm<FormValues>({
    resolver: zodResolver(schema),
    defaultValues: {
      athlete_id: initial?.athlete_id ?? "",
      practitioner_id: initial?.practitioner_id ?? "",
      resource_id: initial?.resource_id ?? "",
      starts_at: initial?.starts_at ?? "",
      ends_at: initial?.ends_at ?? "",
      status: initial?.status ?? "scheduled",
      notes: initial?.notes ?? "",
    },
  });

  return (
    <Modal title={appointmentId ? t("common.edit") : t("agenda.new")} onClose={onClose}>
      <form
        className="grid gap-3"
        onSubmit={form.handleSubmit(async (values) => {
          const payload = {
            ...values,
            athlete_id: Number(values.athlete_id),
            practitioner_id: Number(values.practitioner_id),
            resource_id: Number(values.resource_id),
            notes: values.notes || null,
          };
          try {
            await api(appointmentId ? `/api/v1/appointments/${appointmentId}` : "/api/v1/appointments", {
              method: appointmentId ? "PUT" : "POST",
              body: JSON.stringify(payload),
            });
            onSaved();
          } catch (error) {
            const message = error instanceof ApiError
              ? Object.values(error.errors).flat()[0] ?? error.message
              : "Erreur";
            form.setError("root", { message });
          }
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
        <Field label="Praticien">
          <select className={inputClass} {...form.register("practitioner_id")}>
            <option value="">Choisir</option>
            {practitioners.data?.data.map((person) => (
              <option key={person.id} value={person.id}>{person.name}</option>
            ))}
          </select>
        </Field>
        <Field label="Ressource">
          <select className={inputClass} {...form.register("resource_id")}>
            <option value="">Choisir</option>
            {resources.data?.data.filter((room) => room.is_active).map((room) => (
              <option key={room.id} value={room.id}>{room.name}</option>
            ))}
          </select>
        </Field>
        <Field label="Début">
          <input className={inputClass} type="datetime-local" {...form.register("starts_at")} />
        </Field>
        <Field label="Fin">
          <input className={inputClass} type="datetime-local" {...form.register("ends_at")} />
        </Field>
        <Field label="Statut">
          <select className={inputClass} {...form.register("status")}>
            <option value="scheduled">Prévu</option>
            <option value="arrived">Venu</option>
            <option value="no_show">Absent</option>
            <option value="cancelled">Annulé</option>
          </select>
        </Field>
        <Field label="Note opérationnelle">
          <textarea className={inputClass} rows={2} {...form.register("notes")} />
        </Field>
        {form.formState.errors.root ? <ErrorText>{form.formState.errors.root.message}</ErrorText> : null}
        <Button type="submit">{t("common.save")}</Button>
      </form>
    </Modal>
  );
}
