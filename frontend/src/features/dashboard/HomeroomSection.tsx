import { FileTextOutlined } from '@ant-design/icons'
import { Alert, Button, Card, Col, Flex, Row, Tag, Typography } from 'antd'
import { Link } from 'react-router-dom'
import { ReportProgressBar } from './ReportCardProgress'
import type { DashboardHomeroom } from './types'

interface HomeroomSectionProps {
  homerooms: DashboardHomeroom[]
}

/** Ringkasan rombel perwalian dan progres rapor bagi guru wali kelas. */
export function HomeroomSection({ homerooms }: HomeroomSectionProps) {
  return (
    <section aria-label="Rombel perwalian">
      <Typography.Title level={5} style={{ marginTop: 0, marginBottom: 12 }}>
        Rombel yang Anda Walikan
      </Typography.Title>

      {homerooms.length === 0 ? (
        <Alert
          type="info"
          showIcon
          title="Anda belum menjadi wali kelas pada tahun ajaran ini."
        />
      ) : (
        <Row gutter={[16, 16]}>
          {homerooms.map((room) => (
            <Col key={room.id} xs={24} sm={12} lg={8}>
              <Card
                style={{ height: '100%' }}
                styles={{
                  body: {
                    padding: 16,
                    display: 'flex',
                    flexDirection: 'column',
                    gap: 12,
                    height: '100%',
                  },
                }}
              >
                <Flex justify="space-between" align="center" gap={8}>
                  <Typography.Text strong style={{ fontSize: 16 }}>
                    {room.unit ? `${room.unit} ${room.name}` : room.name}
                  </Typography.Text>
                  <Tag color="green" style={{ marginInlineEnd: 0 }}>
                    {room.students} siswa
                  </Tag>
                </Flex>

                {room.has_report_card && (
                  <>
                    {room.final !== null && room.draft !== null && room.not_started !== null ? (
                      <ReportProgressBar
                        total={room.students}
                        finalCount={room.final}
                        draftCount={room.draft}
                        notStartedCount={room.not_started}
                        ariaLabel={`Progres rapor ${room.unit ? `${room.unit} ` : ''}${room.name}`}
                      />
                    ) : (
                      <Typography.Text type="secondary" style={{ fontSize: 13 }}>
                        Belum ada semester aktif
                      </Typography.Text>
                    )}

                    <div style={{ marginTop: 'auto' }}>
                      <Link to="/rapor">
                        <Button type="primary" icon={<FileTextOutlined />}>
                          Buka Rapor
                        </Button>
                      </Link>
                    </div>
                  </>
                )}
              </Card>
            </Col>
          ))}
        </Row>
      )}
    </section>
  )
}
