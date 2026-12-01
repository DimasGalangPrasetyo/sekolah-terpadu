import { Flex } from 'antd'
import { FinanceSnapshot } from './FinanceSnapshot'
import { ReportCardProgress } from './ReportCardProgress'
import type { DashboardOverview } from './types'
import { UnitCards } from './UnitCards'

interface OverviewSectionProps {
  overview: DashboardOverview
}

/** Ringkasan sekolah untuk pengelola sistem, admin TU, dan keuangan. */
export function OverviewSection({ overview }: OverviewSectionProps) {
  return (
    <Flex vertical gap={24}>
      <UnitCards units={overview.units} assetsGeneral={overview.assets_general} />
      <FinanceSnapshot finance={overview.finance} />
      <ReportCardProgress reportCards={overview.report_cards} />
    </Flex>
  )
}
