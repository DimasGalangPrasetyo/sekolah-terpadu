import { ArrowRightOutlined } from '@ant-design/icons'
import { Button, Card, Col, Flex, Row, Statistic, Typography } from 'antd'
import dayjs from 'dayjs'
import 'dayjs/locale/id'
import { Link } from 'react-router-dom'
import { formatRupiah } from '../../lib/format'
import { can } from '../../lib/permissions'
import { useMe } from '../auth/useMe'
import type { DashboardFinance } from './types'

interface FinanceSnapshotProps {
  finance: DashboardFinance
}

/** Ringkasan keuangan bulan berjalan dan tunggakan jatuh tempo. */
export function FinanceSnapshot({ finance }: FinanceSnapshotProps) {
  const { data: user } = useMe()
  const canOpenFinance = can(user, 'finance.view')
  const periodEnd = dayjs(finance.period.to).locale('id')
  const periodLabel = `1 – ${periodEnd.format('D MMMM YYYY')}`

  return (
    <section aria-label="Keuangan bulan ini">
      <Flex justify="space-between" align="baseline" wrap gap={8} style={{ marginBottom: 12 }}>
        <Typography.Title level={5} style={{ margin: 0 }}>
          Keuangan Bulan Ini
        </Typography.Title>
        <Typography.Text type="secondary" style={{ fontSize: 13 }}>
          Periode {periodLabel}
        </Typography.Text>
      </Flex>

      <Row gutter={[16, 16]}>
        <Col xs={24} sm={12} xl={6}>
          <Card style={{ height: '100%' }} styles={{ body: { padding: 16 } }}>
            <Statistic
              title="Penerimaan"
              value={finance.total_income}
              formatter={(val) => formatRupiah(Number(val))}
              styles={{ content: { fontSize: 20, fontWeight: 700, color: '#0f766e' } }}
            />
            <Typography.Text type="secondary" style={{ display: 'block', marginTop: 6, fontSize: 12 }}>
              Siswa {formatRupiah(finance.student_payments)} · Kas masuk {formatRupiah(finance.other_income)}
            </Typography.Text>
          </Card>
        </Col>

        <Col xs={24} sm={12} xl={6}>
          <Card style={{ height: '100%' }} styles={{ body: { padding: 16 } }}>
            <Statistic
              title="Pengeluaran"
              value={finance.expense}
              formatter={(val) => formatRupiah(Number(val))}
              styles={{ content: { fontSize: 20, fontWeight: 700 } }}
            />
          </Card>
        </Col>

        <Col xs={24} sm={12} xl={6}>
          <Card style={{ height: '100%' }} styles={{ body: { padding: 16 } }}>
            <Statistic
              title="Saldo"
              value={finance.balance}
              formatter={(val) => formatRupiah(Number(val))}
              styles={{
                content: {
                  fontSize: 20,
                  fontWeight: 700,
                  color: finance.balance < 0 ? '#cf1322' : '#0f766e',
                },
              }}
            />
          </Card>
        </Col>

        <Col xs={24} sm={12} xl={6}>
          <Card style={{ height: '100%' }} styles={{ body: { padding: 16 } }}>
            <Statistic
              title="Pembayaran hari ini"
              value={finance.today.total}
              formatter={(val) => formatRupiah(Number(val))}
              styles={{ content: { fontSize: 20, fontWeight: 700 } }}
            />
            <Typography.Text type="secondary" style={{ display: 'block', marginTop: 6, fontSize: 12 }}>
              {finance.today.count} pembayaran
            </Typography.Text>
          </Card>
        </Col>
      </Row>

      <Card style={{ marginTop: 16 }} styles={{ body: { padding: 16 } }}>
        <Flex justify="space-between" align="center" wrap gap={12}>
          <div style={{ minWidth: 0 }}>
            {finance.arrears ? (
              <>
                <Statistic
                  title="Tunggakan jatuh tempo"
                  value={finance.arrears.outstanding}
                  formatter={(val) => formatRupiah(Number(val))}
                  styles={{ content: { fontSize: 22, fontWeight: 700, color: '#cf1322' } }}
                />
                <Typography.Text type="secondary" style={{ display: 'block', marginTop: 4, fontSize: 13 }}>
                  {finance.arrears.students} siswa · {finance.arrears.invoices} tagihan
                </Typography.Text>
              </>
            ) : (
              <>
                <Typography.Text type="secondary" style={{ display: 'block', marginBottom: 4 }}>
                  Tunggakan jatuh tempo
                </Typography.Text>
                <Typography.Text>
                  Terlalu banyak untuk diringkas, lihat laporan Tunggakan
                </Typography.Text>
              </>
            )}
          </div>

          {canOpenFinance && (
            <Link to="/keuangan">
              <Button icon={<ArrowRightOutlined />}>Lihat laporan</Button>
            </Link>
          )}
        </Flex>
      </Card>
    </section>
  )
}
