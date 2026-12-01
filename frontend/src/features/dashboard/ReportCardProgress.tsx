import { Card, Flex, Progress, Typography } from 'antd'
import type { DashboardReportCardProgress } from './types'

interface StackedProgressProps {
  total: number
  finalCount: number
  draftCount: number
  ariaLabel: string
  style?: React.CSSProperties
}

function StackedProgress({ total, finalCount, draftCount, ariaLabel, style }: StackedProgressProps) {
  const safeTotal = Math.max(0, total)
  const finalPct = safeTotal > 0 ? Math.min(100, (finalCount / safeTotal) * 100) : 0
  const filledPct = safeTotal > 0 ? Math.min(100, ((finalCount + draftCount) / safeTotal) * 100) : 0

  return (
    <Progress
      percent={filledPct}
      success={{ percent: finalPct, strokeColor: '#52c41a' }}
      strokeColor="#faad14"
      railColor="#e5e7eb"
      showInfo={false}
      size={['100%', 10]}
      aria-label={ariaLabel}
      style={style}
    />
  )
}

interface ReportProgressBarProps {
  total: number
  finalCount: number
  draftCount: number
  notStartedCount: number
  ariaLabel: string
}

/** Batang progres rapor bertumpuk: Final (hijau), Draft (kuning), Belum dimulai (abu). */
export function ReportProgressBar({
  total,
  finalCount,
  draftCount,
  notStartedCount,
  ariaLabel,
}: ReportProgressBarProps) {
  return (
    <div style={{ minWidth: 0 }}>
      <StackedProgress
        total={total}
        finalCount={finalCount}
        draftCount={draftCount}
        ariaLabel={ariaLabel}
        style={{ marginBottom: 4 }}
      />
      <Flex wrap gap="4px 12px" style={{ fontSize: 12 }}>
        <Typography.Text style={{ color: '#389e0d' }}>Final: {finalCount}</Typography.Text>
        <Typography.Text style={{ color: '#d48806' }}>Draft: {draftCount}</Typography.Text>
        <Typography.Text type="secondary">Belum dimulai: {notStartedCount}</Typography.Text>
      </Flex>
    </div>
  )
}

interface ReportCardProgressProps {
  reportCards: DashboardReportCardProgress[] | null
}

function LegendDot({ color, label }: { color: string; label: string }) {
  return (
    <Flex align="center" gap={6}>
      <span
        aria-hidden
        style={{
          width: 10,
          height: 10,
          borderRadius: '50%',
          backgroundColor: color,
          display: 'inline-block',
          flex: '0 0 auto',
        }}
      />
      <Typography.Text type="secondary" style={{ fontSize: 12 }}>
        {label}
      </Typography.Text>
    </Flex>
  )
}

/** Progres pengisian rapor per unit SD/SMP pada semester aktif. */
export function ReportCardProgress({ reportCards }: ReportCardProgressProps) {
  if (reportCards !== null && reportCards.length === 0) {
    return null
  }

  return (
    <section aria-label="Progres rapor">
      <Flex justify="space-between" align="center" wrap gap={8} style={{ marginBottom: 12 }}>
        <Typography.Title level={5} style={{ margin: 0 }}>
          Progres Rapor
        </Typography.Title>
        {reportCards !== null && (
          <Flex wrap gap="4px 12px">
            <LegendDot color="#52c41a" label="Final" />
            <LegendDot color="#faad14" label="Draft" />
            <LegendDot color="#e5e7eb" label="Belum dimulai" />
          </Flex>
        )}
      </Flex>

      <Card styles={{ body: { padding: 16 } }}>
        {reportCards === null ? (
          <Typography.Text type="secondary">Belum ada semester aktif</Typography.Text>
        ) : (
          <Flex vertical gap={16}>
            {reportCards.map((row) => (
              <Flex key={row.unit} wrap align="center" gap="8px 16px">
                <Typography.Text strong style={{ minWidth: 48 }}>
                  {row.unit}
                </Typography.Text>
                <div style={{ flex: '1 1 200px', minWidth: 0 }}>
                  <StackedProgress
                    total={row.students}
                    finalCount={row.final}
                    draftCount={row.draft}
                    ariaLabel={`Progres rapor unit ${row.unit}`}
                    style={{ margin: 0 }}
                  />
                </div>
                <Flex wrap gap="4px 10px" style={{ fontSize: 13 }}>
                  <Typography.Text style={{ color: '#389e0d' }}>Final {row.final}</Typography.Text>
                  <Typography.Text style={{ color: '#d48806' }}>Draft {row.draft}</Typography.Text>
                  <Typography.Text type="secondary">Belum {row.not_started}</Typography.Text>
                  <Typography.Text type="secondary">({row.students} siswa)</Typography.Text>
                </Flex>
              </Flex>
            ))}
          </Flex>
        )}
      </Card>
    </section>
  )
}
