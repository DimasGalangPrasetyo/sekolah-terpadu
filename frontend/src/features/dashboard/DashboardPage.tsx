import { ReloadOutlined } from '@ant-design/icons'
import { useQuery } from '@tanstack/react-query'
import { Alert, Button, Card, Col, Flex, Row, Skeleton, Typography } from 'antd'
import { Link } from 'react-router-dom'
import { getErrorMessage } from '../../api/errors'
import { visibleNav } from '../../app/navigation'
import { PageHeader } from '../../components/PageHeader'
import { ROLE_LABELS, SEMESTER_LABELS } from '../../lib/constants'
import { can } from '../../lib/permissions'
import { useMe } from '../auth/useMe'
import { dashboardQueryKey, getDashboard } from './api'
import { HomeroomSection } from './HomeroomSection'
import { OverviewSection } from './OverviewSection'

const wibFormatter = new Intl.DateTimeFormat('id-ID', {
  timeZone: 'Asia/Jakarta',
  day: '2-digit',
  month: 'short',
  year: 'numeric',
  hour: '2-digit',
  minute: '2-digit',
  hour12: false,
})

function formatWibDateTime(iso: string): string {
  const date = new Date(iso)
  if (Number.isNaN(date.getTime())) return '-'
  const parts = Object.fromEntries(wibFormatter.formatToParts(date).map((p) => [p.type, p.value]))
  return `${parts.day} ${parts.month} ${parts.year} ${parts.hour}:${parts.minute} WIB`
}

export function DashboardPage() {
  const { data: user } = useMe()

  const dashboard = useQuery({
    queryKey: dashboardQueryKey(user?.id ?? 0),
    queryFn: getDashboard,
    enabled: Boolean(user),
    staleTime: 60_000,
  })

  if (!user) return null

  const shortcuts = visibleNav(user).filter((item) => item.key !== 'home')
  const canManageMaster = can(user, 'master.manage')
  const isAdminViewer = can(user, 'reports.view')
  const data = dashboard.data
  const semester = data?.academic.semester
  const semesterLabel = semester ? (SEMESTER_LABELS[semester.name] ?? semester.name) : null

  return (
    <Flex vertical gap={20}>
      <div>
        <PageHeader
          title={`Selamat datang, ${user.name}`}
          subtitle={ROLE_LABELS[user.roles[0] ?? ''] ?? undefined}
          actions={
            <Button
              icon={<ReloadOutlined />}
              loading={dashboard.isFetching}
              onClick={() => void dashboard.refetch()}
            >
              Muat ulang
            </Button>
          }
        />

        {data && (
          <Flex justify="space-between" align="center" wrap gap={8}>
            {data.academic.year ? (
              <Typography.Text>
                Tahun ajaran <strong>{data.academic.year.name}</strong> ·{' '}
                <strong>{semesterLabel ?? 'Belum ada semester aktif'}</strong>
              </Typography.Text>
            ) : (
              <span />
            )}
            <Typography.Text type="secondary" style={{ fontSize: 13 }}>
              Diperbarui {formatWibDateTime(data.generated_at)}
            </Typography.Text>
          </Flex>
        )}
      </div>

      {dashboard.isPending && <Skeleton active paragraph={{ rows: 8 }} />}

      {dashboard.isError && (
        <Alert
          type="error"
          showIcon
          title="Gagal memuat ringkasan beranda"
          description={getErrorMessage(dashboard.error)}
          action={
            <Button size="small" onClick={() => void dashboard.refetch()}>
              Coba lagi
            </Button>
          }
        />
      )}

      {data && !data.academic.year && (
        <Alert
          type="warning"
          showIcon
          title="Belum ada tahun ajaran aktif"
          description={
            canManageMaster
              ? 'Aktifkan tahun ajaran melalui menu Data Master agar data siswa, rombel, dan rapor tampil.'
              : isAdminViewer
                ? 'Tahun ajaran aktif belum ditetapkan. Pengaktifan dilakukan oleh Admin TU melalui menu Data Master.'
                : 'Tahun ajaran aktif belum ditetapkan. Hubungi admin TU sekolah.'
          }
          action={
            canManageMaster ? (
              <Link to="/master">
                <Button size="small">Buka Data Master</Button>
              </Link>
            ) : undefined
          }
        />
      )}

      {data?.overview && <OverviewSection overview={data.overview} />}

      {data?.homerooms && <HomeroomSection homerooms={data.homerooms} />}

      <section aria-label="Pintasan menu">
        <Typography.Title level={5} style={{ marginTop: 0, marginBottom: 12 }}>
          Menu
        </Typography.Title>
        <Row gutter={[16, 16]}>
          {shortcuts.map((item) => (
            <Col key={item.key} xs={24} sm={12} lg={8}>
              <Link to={item.path} style={{ display: 'block', height: '100%' }}>
                <Card hoverable style={{ height: '100%' }} styles={{ body: { padding: 16 } }}>
                  <Flex gap={14} align="center">
                    <span style={{ fontSize: 26, color: '#0f766e', lineHeight: 1 }}>{item.icon}</span>
                    <div style={{ minWidth: 0 }}>
                      <Typography.Text strong style={{ fontSize: 16 }}>
                        {item.label}
                      </Typography.Text>
                      <div>
                        <Typography.Text type="secondary">{item.description}</Typography.Text>
                      </div>
                    </div>
                  </Flex>
                </Card>
              </Link>
            </Col>
          ))}
        </Row>
      </section>
    </Flex>
  )
}
