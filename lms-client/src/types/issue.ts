export interface IssueStudentOption {
  id: number
  name: string
  student_id: string
}

export interface IssueBookInfo {
  id: number
  title: string
  author: string
}

export interface IssueCopyOption {
  id: number
  book_id: number
  barcode: string
  book: IssueBookInfo
}

export interface BookIssue {
  id: number
  student_id: number
  book_copy_id: number
  issued_by: number
  issued_at: string
  due_date: string
  returned_at: string | null
  notes?: string | null
  return_notes?: string | null
  student: IssueStudentOption
  book_copy: IssueCopyOption
  issuer?: {
    id: number
    name: string
  }
}

export interface CreateBookIssuePayload {
  student_id: number
  book_copy_id: number
  due_date: string
  notes?: string
}
