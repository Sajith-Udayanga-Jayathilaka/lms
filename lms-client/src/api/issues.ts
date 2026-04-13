import http from './http'
import type {
  BookIssue,
  CreateBookIssuePayload,
  IssueCopyOption,
  IssueStudentOption,
} from '../types/issue'

type ApiResponse<T> = {
  data: T
}

type IssueOptionsResponse = {
  students: IssueStudentOption[]
  available_copies: IssueCopyOption[]
}

export const getBookIssues = async () => {
  const response = await http.get<ApiResponse<BookIssue[]> | BookIssue[]>('/book-issues')
  return (response.data as ApiResponse<BookIssue[]>).data ?? (response.data as BookIssue[])
}

export const getBookIssueOptions = async () => {
  const response = await http.get<ApiResponse<IssueOptionsResponse> | IssueOptionsResponse>('/book-issues/options')
  const payload = (response.data as ApiResponse<IssueOptionsResponse>).data ?? (response.data as IssueOptionsResponse)

  return {
    students: payload.students,
    availableCopies: payload.available_copies,
  }
}

export const createBookIssue = async (payload: CreateBookIssuePayload) => {
  const response = await http.post<ApiResponse<BookIssue> | BookIssue>('/book-issues', payload)
  return (response.data as ApiResponse<BookIssue>).data ?? (response.data as BookIssue)
}

export const returnBookIssue = async (issueId: number, returnNotes?: string) => {
  const response = await http.patch<ApiResponse<BookIssue> | BookIssue>(`/book-issues/${issueId}/return`, {
    return_notes: returnNotes ?? null,
  })
  return (response.data as ApiResponse<BookIssue>).data ?? (response.data as BookIssue)
}
