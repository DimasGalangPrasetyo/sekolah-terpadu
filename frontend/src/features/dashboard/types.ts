export interface DashboardAcademic {
  year: { id: number; name: string } | null
  semester: { id: number; name: string } | null
}

export interface DashboardUnitRow {
  code: string
  name: string
  students: number
  classrooms: number
  staff: number
  assets: number
}

export interface DashboardReportCardProgress {
  unit: string
  students: number
  draft: number
  final: number
  not_started: number
}

export interface DashboardFinance {
  period: { from: string; to: string }
  student_payments: number
  other_income: number
  total_income: number
  expense: number
  balance: number
  arrears: { students: number; invoices: number; outstanding: number } | null
  today: { date: string; count: number; total: number }
}

export interface DashboardOverview {
  units: DashboardUnitRow[]
  assets_general: number
  report_cards: DashboardReportCardProgress[] | null
  finance: DashboardFinance
}

export interface DashboardHomeroom {
  id: number
  name: string
  unit: string | null
  has_report_card: boolean
  students: number
  draft: number | null
  final: number | null
  not_started: number | null
}

export interface DashboardData {
  academic: DashboardAcademic
  overview?: DashboardOverview
  homerooms?: DashboardHomeroom[]
  generated_at: string
}
