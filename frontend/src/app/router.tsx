import { Navigate, RouterProvider, createBrowserRouter } from "react-router-dom";
import { AppShell } from "../components/AppShell";
import { LoginPage } from "../features/auth/LoginPage";
import { AgendaPage } from "../features/agenda/AgendaPage";
import { AthleteDetailPage } from "../features/athletes/AthleteDetailPage";
import { AthleteFormPage } from "../features/athletes/AthleteFormPage";
import { AthletesPage } from "../features/athletes/AthletesPage";
import { DashboardPage } from "../features/dashboard/DashboardPage";
import { PackagesPage } from "../features/packages/PackagesPage";
import { PaymentsPage } from "../features/payments/PaymentsPage";
import { SettingsPage } from "../features/settings/SettingsPage";
import { useAuth } from "../lib/auth";
import type { ReactNode } from "react";

function Guard({ children }: { children: ReactNode }) {
  const { user, ready } = useAuth();
  if (!ready) {
    return <p className="p-6 text-sm">Chargement…</p>;
  }
  if (!user) {
    return <Navigate to="/login" replace />;
  }
  return children;
}

const router = createBrowserRouter([
  { path: "/login", element: <LoginPage /> },
  {
    path: "/",
    element: (
      <Guard>
        <AppShell />
      </Guard>
    ),
    children: [
      { index: true, element: <DashboardPage /> },
      { path: "athletes", element: <AthletesPage /> },
      { path: "athletes/new", element: <AthleteFormPage /> },
      { path: "athletes/:id", element: <AthleteDetailPage /> },
      { path: "athletes/:id/edit", element: <AthleteFormPage /> },
      { path: "agenda", element: <AgendaPage /> },
      { path: "packages", element: <PackagesPage /> },
      { path: "payments", element: <PaymentsPage /> },
      { path: "settings", element: <SettingsPage /> },
    ],
  },
]);

export function AppRouter() {
  return <RouterProvider router={router} />;
}
