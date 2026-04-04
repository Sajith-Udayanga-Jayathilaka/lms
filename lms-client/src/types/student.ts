export interface Student {
  id: number
  student_id: string
  name: string
  email: string
  phone?: string
  department?: string
  photo_path?: string
  is_active: boolean
  is_deleted: boolean
  created_at?: string
  updated_at?: string
}

export interface CreateStudentPayload {
  name: string
  email: string
  phone?: string
  department?: string
  photo?: File
  is_active: boolean
}
