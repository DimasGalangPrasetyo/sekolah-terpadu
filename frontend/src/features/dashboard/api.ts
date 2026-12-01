import { http } from '../../api/client'
import type { DashboardData } from './types'

export const dashboardQueryKey = (userId: number) => ['dashboard', userId] as const

export async function getDashboard(): Promise<DashboardData> {
  const { data } = await http.get<{ data: DashboardData }>('/dashboard')
  return data.data
}
