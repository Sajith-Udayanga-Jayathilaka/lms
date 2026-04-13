export interface DashboardStatSnapshot {
  totalVolumes: number
  activePatrons: number
  booksOnLoan: number
  overdueReturns: number
}

export interface DashboardRecentRow {
  title: string
  patron: string
  dueDate: string | null
  status: 'on loan' | 'overdue' | 'returned'
}

export interface DashboardCollectionRow {
  label: string
  count: number
  pct: number
}

export interface DashboardMetrics {
  stats: DashboardStatSnapshot
  recentCirculation: DashboardRecentRow[]
  collectionSnapshot: DashboardCollectionRow[]
}
