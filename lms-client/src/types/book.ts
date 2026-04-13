export interface BookCopy {
  id: number
  book_id: number
  barcode: string
  is_active: boolean
  is_deleted: boolean
}

export interface Book {
  id: number
  title: string
  author: string
  isbn?: string | null
  published_year?: number | null
  quantity: number
  is_active: boolean
  is_deleted: boolean
  copies?: BookCopy[]
}

export interface CreateBookPayload {
  title: string
  author: string
  isbn?: string | null
  published_year?: number | null
  quantity?: number
  is_active?: boolean
}
