export type AppointmentStatus = "scheduled" | "arrived" | "no_show" | "cancelled";
export type Gender = "male" | "female" | "other";
export type AthleteLevel = "amateur" | "prospect" | "professional";
export type BookingSource = "walk_in" | "phone" | "instagram" | "referral" | "website" | "other";
export type PackageStatus = "active" | "exhausted" | "expired" | "cancelled";
export type PaymentMethod = "cash" | "card" | "transfer";
export type Specialty = "physiotherapy" | "osteopathy" | "manual_therapy" | "physical_preparation";
export type RoleName = "admin" | "practitioner" | "secretary";

export type AuthUser = {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  locale: string;
  is_active: boolean;
  roles: RoleName[];
  permissions: string[];
  two_factor_enabled: boolean;
  practitioner_profile?: {
    specialty: Specialty;
    calendar_color: string;
    is_bookable: boolean;
  } | null;
};

export type Athlete = {
  id: number;
  first_name: string;
  last_name: string;
  full_name: string;
  phone: string;
  email: string | null;
  gender: Gender;
  birth_date: string;
  age: number;
  weight_kg: number | null;
  height_cm: number | null;
  sport: string | null;
  level: AthleteLevel;
  club: string | null;
  goal: string | null;
  booking_source: BookingSource;
  medical_history?: string | null;
  current_injury?: string | null;
  clinical_notes?: string | null;
  created_at: string;
};

export type Room = {
  id: number;
  name: string;
  code: string;
  color: string;
  is_active: boolean;
  sort_order: number;
};

export type Practitioner = {
  id: number;
  name: string;
  specialty: Specialty;
  calendar_color: string;
};

export type Appointment = {
  id: number;
  athlete_id: number;
  practitioner_id: number;
  resource_id: number;
  starts_at: string;
  ends_at: string;
  status: AppointmentStatus;
  notes: string | null;
  cancellation_reason: string | null;
  athlete?: { id: number; first_name: string; last_name: string; full_name: string; phone: string };
  practitioner?: { id: number; name: string; calendar_color: string | null };
  resource?: { id: number; name: string; code: string; color: string };
};

export type Technique = {
  id: number;
  name: string;
  slug: string;
  is_active: boolean;
  sort_order: number;
};

export type ServiceItem = {
  id: number;
  name: string;
  slug: string;
  is_active: boolean;
  sort_order: number;
};

export type PackagePlan = {
  id: number;
  name: string;
  code: string;
  service_id: number;
  sessions_included: number;
  validity_days: number;
  price_mad: number;
  is_active: boolean;
  service?: { id: number; name: string };
};

export type AthletePackage = {
  id: number;
  athlete_id: number;
  package_plan_id: number;
  sessions_total: number;
  sessions_remaining: number;
  price_paid_mad: number;
  purchased_at: string;
  expires_at: string;
  status: PackageStatus;
  plan?: { id: number; name: string; code: string };
  athlete?: { id: number; full_name: string };
};

export type CareSession = {
  id: number;
  appointment_id: number | null;
  athlete_id: number;
  practitioner_id: number;
  athlete_package_id: number;
  technique_id: number;
  treated_area: string;
  vas_before: number;
  vas_after: number;
  notes: string | null;
  performed_at: string;
  technique?: { id: number; name: string };
  practitioner?: { id: number; name: string };
  package?: { id: number; sessions_remaining: number; status: PackageStatus; plan_name: string | null };
};

export type Payment = {
  id: number;
  athlete_id: number;
  athlete_package_id: number | null;
  service_id: number;
  amount_mad: number;
  method: PaymentMethod;
  paid_at: string;
  receipt_number: string;
  notes: string | null;
  athlete?: { id: number; full_name: string };
  service?: { id: number; name: string };
};

export type HourWindow = {
  weekday: number;
  opens_at: string;
  closes_at: string;
};

export type DashboardData = {
  today_count: number;
  today_appointments: Appointment[];
  month_sessions_count: number;
  no_show_rate: number | null;
  occupancy: Array<{
    resource_id: number;
    name: string;
    color: string;
    booked_minutes: number;
    open_minutes: number;
    rate: number | null;
  }>;
  new_athletes_count: number;
  retention_rate: number | null;
  revenue?: {
    total: number;
    by_service: Array<{ service_id: number; name: string | null; total: number }>;
  };
};

export type ActivityLog = {
  id: number;
  action: string;
  athlete_id: number | null;
  attribute_names: string[] | null;
  created_at: string;
  user?: { id: number; name: string } | null;
};

export type Page<T> = {
  data: T[];
  meta?: { current_page: number; last_page: number; total: number };
};
