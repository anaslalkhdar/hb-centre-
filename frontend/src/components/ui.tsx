import type { ReactNode } from "react";
import { Link } from "react-router-dom";

export const inputClass =
  "w-full rounded-lg border border-[var(--line)] bg-[var(--card)] px-3 py-2 text-sm text-[var(--ink)] outline-none focus:border-[var(--brand)]";

export function Button({
  children,
  tone = "primary",
  type = "button",
  disabled,
  onClick,
  to,
}: {
  children: ReactNode;
  tone?: "primary" | "ghost" | "danger";
  type?: "button" | "submit";
  disabled?: boolean;
  onClick?: () => void;
  to?: string;
}) {
  const styles = {
    primary: "bg-[var(--brand)] text-[var(--brand-ink)]",
    ghost: "border border-[var(--line)] bg-transparent text-[var(--ink)]",
    danger: "bg-transparent text-[var(--danger)]",
  }[tone];
  const className = `inline-flex rounded-lg px-3 py-2 text-sm font-medium disabled:opacity-50 ${styles}`;

  if (to) {
    return (
      <Link to={to} className={className}>
        {children}
      </Link>
    );
  }

  return (
    <button type={type} disabled={disabled} onClick={onClick} className={className}>
      {children}
    </button>
  );
}

export function Field({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
  return (
    <label className="grid gap-1 text-sm">
      <span className="text-[var(--muted)]">{label}</span>
      {children}
      {error ? <span className="text-[var(--danger)]">{error}</span> : null}
    </label>
  );
}

export function Card({ children, title }: { children: ReactNode; title?: string }) {
  return (
    <section className="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
      {title ? <h2 className="mb-3 text-sm font-semibold">{title}</h2> : null}
      {children}
    </section>
  );
}

export function Modal({ title, onClose, children }: { title: string; onClose: () => void; children: ReactNode }) {
  return (
    <div className="fixed inset-0 z-30 flex items-end justify-center bg-black/40 p-4 sm:items-center">
      <div className="max-h-[90vh] w-full max-w-lg overflow-auto rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
        <div className="mb-4 flex items-center justify-between gap-3">
          <h2 className="text-lg font-semibold">{title}</h2>
          <button type="button" onClick={onClose} className="text-sm text-[var(--muted)]">
            Fermer
          </button>
        </div>
        {children}
      </div>
    </div>
  );
}

export function Badge({ children }: { children: ReactNode }) {
  return (
    <span className="inline-flex rounded-full border border-[var(--line)] px-2 py-0.5 text-xs text-[var(--muted)]">
      {children}
    </span>
  );
}

export function ErrorText({ children }: { children: ReactNode }) {
  return <p className="text-sm text-[var(--danger)]">{children}</p>;
}
