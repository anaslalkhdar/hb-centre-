import type {
  AppointmentStatus,
  AthleteLevel,
  BookingSource,
  Gender,
  PackageStatus,
  PaymentMethod,
  RoleName,
  Specialty,
} from "./types";

export function formatMad(value: number): string {
  return new Intl.NumberFormat("fr-MA", {
    style: "currency",
    currency: "MAD",
    maximumFractionDigits: 0,
  }).format(value);
}

export function formatPercent(value: number | null): string {
  if (value === null) {
    return "—";
  }
  return new Intl.NumberFormat("fr-MA", { style: "percent", maximumFractionDigits: 0 }).format(value);
}

const centerOffsetMs = 60 * 60 * 1000;

function centerParts(iso: string): { year: number; month: number; day: number; hour: number; minute: number } | null {
  const hasZone = /(?:[zZ]|[+-]\d{2}:\d{2})$/.test(iso);
  if (hasZone) {
    const parsed = new Date(iso);
    if (Number.isNaN(parsed.getTime())) {
      return null;
    }
    const shifted = new Date(parsed.getTime() + centerOffsetMs);
    return {
      year: shifted.getUTCFullYear(),
      month: shifted.getUTCMonth() + 1,
      day: shifted.getUTCDate(),
      hour: shifted.getUTCHours(),
      minute: shifted.getUTCMinutes(),
    };
  }
  const match = /^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/.exec(iso);
  if (!match) {
    return null;
  }
  return {
    year: Number(match[1]),
    month: Number(match[2]),
    day: Number(match[3]),
    hour: Number(match[4]),
    minute: Number(match[5]),
  };
}

function pad(value: number): string {
  return String(value).padStart(2, "0");
}

export function formatTime(iso: string): string {
  const clock = centerParts(iso);
  if (!clock) {
    return iso;
  }
  return `${pad(clock.hour)}:${pad(clock.minute)}`;
}

export function formatDate(value: string): string {
  const [year, month, day] = value.slice(0, 10).split("-").map(Number);
  return new Intl.DateTimeFormat("fr-MA", { day: "2-digit", month: "short", year: "numeric" }).format(
    new Date(year, (month ?? 1) - 1, day),
  );
}

export function formatDateTime(iso: string): string {
  const clock = centerParts(iso);
  if (!clock) {
    return iso;
  }
  const date = new Intl.DateTimeFormat("fr-MA", { day: "2-digit", month: "short" }).format(
    new Date(clock.year, clock.month - 1, clock.day),
  );
  return `${date}, ${pad(clock.hour)}:${pad(clock.minute)}`;
}

export function centerToday(): Date {
  const shifted = new Date(Date.now() + centerOffsetMs);
  return new Date(shifted.getUTCFullYear(), shifted.getUTCMonth(), shifted.getUTCDate());
}

export function toCenterInput(iso: string): string {
  const clock = centerParts(iso);
  if (!clock) {
    return iso.slice(0, 16);
  }
  return `${clock.year}-${pad(clock.month)}-${pad(clock.day)}T${pad(clock.hour)}:${pad(clock.minute)}`;
}

export function dayKey(date: Date): string {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

export function whatsAppUrl(phone: string, message: string): string {
  const digits = phone.replace(/\D/g, "");
  return `https://wa.me/${digits}?text=${encodeURIComponent(message)}`;
}

export function genderLabel(value: Gender): string {
  switch (value) {
    case "male":
      return "Homme";
    case "female":
      return "Femme";
    case "other":
      return "Autre";
    default: {
      const exhaustive: never = value;
      return exhaustive;
    }
  }
}

export function levelLabel(value: AthleteLevel): string {
  switch (value) {
    case "amateur":
      return "Amateur";
    case "prospect":
      return "Espoir";
    case "professional":
      return "Pro";
    default: {
      const exhaustive: never = value;
      return exhaustive;
    }
  }
}

export function sourceLabel(value: BookingSource): string {
  switch (value) {
    case "walk_in":
      return "Sur place";
    case "phone":
      return "Téléphone";
    case "instagram":
      return "Instagram";
    case "referral":
      return "Recommandation";
    case "website":
      return "Site web";
    case "other":
      return "Autre";
    default: {
      const exhaustive: never = value;
      return exhaustive;
    }
  }
}

export function statusLabel(value: AppointmentStatus): string {
  switch (value) {
    case "scheduled":
      return "Prévu";
    case "arrived":
      return "Venu";
    case "no_show":
      return "Absent";
    case "cancelled":
      return "Annulé";
    default: {
      const exhaustive: never = value;
      return exhaustive;
    }
  }
}

export function packageStatusLabel(value: PackageStatus): string {
  switch (value) {
    case "active":
      return "Actif";
    case "exhausted":
      return "Épuisé";
    case "expired":
      return "Expiré";
    case "cancelled":
      return "Annulé";
    default: {
      const exhaustive: never = value;
      return exhaustive;
    }
  }
}

export function methodLabel(value: PaymentMethod): string {
  switch (value) {
    case "cash":
      return "Espèces";
    case "card":
      return "Carte";
    case "transfer":
      return "Virement";
    default: {
      const exhaustive: never = value;
      return exhaustive;
    }
  }
}

export function roleLabel(value: RoleName): string {
  switch (value) {
    case "admin":
      return "Admin";
    case "practitioner":
      return "Soignant";
    case "secretary":
      return "Secrétaire";
    default: {
      const exhaustive: never = value;
      return exhaustive;
    }
  }
}

export function specialtyLabel(value: Specialty): string {
  switch (value) {
    case "physiotherapy":
      return "Kinésithérapie";
    case "osteopathy":
      return "Ostéopathie";
    case "manual_therapy":
      return "Thérapie manuelle";
    case "physical_preparation":
      return "Préparation physique";
    default: {
      const exhaustive: never = value;
      return exhaustive;
    }
  }
}
