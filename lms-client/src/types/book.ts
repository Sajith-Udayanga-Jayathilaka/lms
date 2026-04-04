export interface Book {
  id: number
  title: string
  author: string
  isbn?: string | null
  published_year?: number | null
  quantity: number
  is_active: boolean
  is_deleted: boolean
}

export interface CreateBookPayload {
  title: string
  author: string
  isbn?: string | null
  published_year?: number | null
  quantity?: number
  is_active?: boolean
}
