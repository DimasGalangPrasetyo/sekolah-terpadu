import { Card, Col, Flex, Row, Statistic, Tag, Typography } from 'antd'
import type { DashboardUnitRow } from './types'

interface UnitCardsProps {
  units: DashboardUnitRow[]
  assetsGeneral: number
}

/** Ringkasan siswa aktif, rombel, staf, dan aset per unit sekolah. */
export function UnitCards({ units, assetsGeneral }: UnitCardsProps) {
  return (
    <section aria-label="Ringkasan per unit">
      <Typography.Title level={5} style={{ marginTop: 0, marginBottom: 12 }}>
        Ringkasan Unit
      </Typography.Title>
      <Row gutter={[16, 16]}>
        {units.map((unit) => (
          <Col key={unit.code} xs={24} sm={12} lg={8}>
            <Card style={{ height: '100%' }} styles={{ body: { padding: 16 } }}>
              <Flex justify="space-between" align="center" gap={8} style={{ marginBottom: 8 }}>
                <Typography.Text strong style={{ fontSize: 15 }}>
                  {unit.name}
                </Typography.Text>
                <Tag color="cyan" style={{ marginInlineEnd: 0 }}>
                  {unit.code}
                </Tag>
              </Flex>
              <Statistic
                title="Siswa aktif"
                value={unit.students}
                styles={{ content: { fontSize: 28, fontWeight: 700, color: '#0f766e' } }}
              />
              <Typography.Text type="secondary" style={{ display: 'block', marginTop: 8, fontSize: 13 }}>
                {unit.classrooms} Rombel · {unit.staff} Staf · {unit.assets} Aset
              </Typography.Text>
            </Card>
          </Col>
        ))}
      </Row>
      {assetsGeneral > 0 && (
        <Typography.Text type="secondary" style={{ display: 'block', marginTop: 8, fontSize: 13 }}>
          Aset tanpa unit: {assetsGeneral}
        </Typography.Text>
      )}
    </section>
  )
}
