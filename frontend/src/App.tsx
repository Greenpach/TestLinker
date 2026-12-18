import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { createBrowserRouter, RouterProvider } from 'react-router'
import Layout from './components/Layout'
import NotFoundPage from './components/NotFoundPage'
import AdminDashboardPage from './features/admin/AdminDashboardPage'
import AdminLayout from './features/admin/AdminLayout'
import AuditPage from './features/admin/AuditPage'
import CategoriesAdminPage from './features/admin/CategoriesAdminPage'
import MemberPage from './features/admin/MemberPage'
import MembersPage from './features/admin/MembersPage'
import PlansAdminPage from './features/admin/PlansAdminPage'
import ReportsPage from './features/admin/ReportsPage'
import SettingsAdminPage from './features/admin/SettingsAdminPage'
import StaffPage from './features/admin/StaffPage'
import ForgotPasswordPage from './features/auth/ForgotPasswordPage'
import { GuestOnly, RequireAuth } from './features/auth/guards'
import LoginPage from './features/auth/LoginPage'
import RegisterPage from './features/auth/RegisterPage'
import ResetPasswordPage from './features/auth/ResetPasswordPage'
import VerifyEmailPage from './features/auth/VerifyEmailPage'
import BillingPage from './features/billing/BillingPage'
import PaymentReturnPage from './features/billing/PaymentReturnPage'
import PlansPage from './features/billing/PlansPage'
import { billingEnabled } from './features/billing/flags'
import ApplicationPage from './features/catalog/ApplicationPage'
import CampaignPage from './features/catalog/CampaignPage'
import CatalogPage from './features/catalog/CatalogPage'
import ApplicationFormPage from './features/dev/ApplicationFormPage'
import CampaignFormPage from './features/dev/CampaignFormPage'
import DevCampaignPage from './features/dev/DevCampaignPage'
import DevDashboardPage from './features/dev/DevDashboardPage'
import ConversationPage from './features/messages/ConversationPage'
import MessagesPage from './features/messages/MessagesPage'
import ModerationPage from './features/moderation/ModerationPage'
import LegalPage from './features/legal/LegalPage'
import NotificationsPage from './features/notifications/NotificationsPage'
import MyCandidaciesPage from './features/recruitment/MyCandidaciesPage'
import MyTestPage from './features/testing/MyTestPage'
import AccountPage from './features/profile/AccountPage'
import PublicProfilePage from './features/profile/PublicProfilePage'

const routes = [
  {
    element: <Layout />,
    children: [
      { path: '/', element: <CatalogPage /> },
      { path: '/campaigns/:id', element: <CampaignPage /> },
      { path: '/apps/:id', element: <ApplicationPage /> },
      { path: '/dev', element: <RequireAuth><DevDashboardPage /></RequireAuth> },
      { path: '/dev/apps/new', element: <RequireAuth><ApplicationFormPage /></RequireAuth> },
      { path: '/dev/apps/:id', element: <RequireAuth><ApplicationFormPage /></RequireAuth> },
      { path: '/dev/campaigns/new', element: <RequireAuth><CampaignFormPage /></RequireAuth> },
      { path: '/dev/campaigns/:id', element: <RequireAuth><DevCampaignPage /></RequireAuth> },
      { path: '/dev/campaigns/:id/edit', element: <RequireAuth><CampaignFormPage /></RequireAuth> },
      { path: '/moderation', element: <RequireAuth><ModerationPage /></RequireAuth> },
      {
        path: '/admin',
        element: <RequireAuth><AdminLayout /></RequireAuth>,
        children: [
          { index: true, element: <AdminDashboardPage /> },
          { path: 'members', element: <MembersPage /> },
          { path: 'members/:id', element: <MemberPage /> },
          { path: 'reports', element: <ReportsPage /> },
          { path: 'staff', element: <StaffPage /> },
          { path: 'plans', element: <PlansAdminPage /> },
          { path: 'categories', element: <CategoriesAdminPage /> },
          { path: 'settings', element: <SettingsAdminPage /> },
          { path: 'audit', element: <AuditPage /> },
        ],
      },
      { path: '/candidacies', element: <RequireAuth><MyCandidaciesPage /></RequireAuth> },
      { path: '/candidacies/:id/test', element: <RequireAuth><MyTestPage /></RequireAuth> },
      { path: '/messages', element: <RequireAuth><MessagesPage /></RequireAuth> },
      { path: '/messages/:id', element: <RequireAuth><ConversationPage /></RequireAuth> },
      // Offres et paiement : seulement si le paiement est réactivé (tout est gratuit pour le moment).
      ...(billingEnabled
        ? [
            { path: '/premium', element: <PlansPage /> },
            { path: '/billing', element: <RequireAuth><BillingPage /></RequireAuth> },
            { path: '/billing/return', element: <RequireAuth><PaymentReturnPage /></RequireAuth> },
          ]
        : []),
      { path: '/notifications', element: <RequireAuth><NotificationsPage /></RequireAuth> },
      { path: '/login', element: <GuestOnly><LoginPage /></GuestOnly> },
      { path: '/register', element: <GuestOnly><RegisterPage /></GuestOnly> },
      { path: '/forgot-password', element: <GuestOnly><ForgotPasswordPage /></GuestOnly> },
      { path: '/reset-password', element: <GuestOnly><ResetPasswordPage /></GuestOnly> },
      { path: '/verify-email', element: <VerifyEmailPage /> },
      { path: '/account', element: <RequireAuth><AccountPage /></RequireAuth> },
      { path: '/u/:username', element: <PublicProfilePage /> },
      { path: '/terms', element: <LegalPage page="terms" /> },
      { path: '/privacy', element: <LegalPage page="privacy" /> },
      { path: '*', element: <NotFoundPage /> },
    ],
  },
]

const queryClient = new QueryClient({
  defaultOptions: { queries: { refetchOnWindowFocus: false } },
})

const router = createBrowserRouter(routes)

export default function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <RouterProvider router={router} />
    </QueryClientProvider>
  )
}
