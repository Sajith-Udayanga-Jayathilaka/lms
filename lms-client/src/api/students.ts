import http from './http'
import type { Student, CreateStudentPayload } from '../types/student'

type ApiListResponse<T> = {
	data: T
}

export type StudentPayload = Omit<Student, 'id' | 'student_id'>

export const getStudents = async () => {
	const response = await http.get<ApiListResponse<Student[]> | Student[]>('/students')
	return (response.data as ApiListResponse<Student[]>).data ?? (response.data as Student[])
}

export const getStudent = async (id: number) => {
	const response = await http.get<ApiListResponse<Student> | Student>(`/students/${id}`)
	return (response.data as ApiListResponse<Student>).data ?? (response.data as Student)
}

export const createStudent = async (payload: CreateStudentPayload) => {
	const formData = new FormData()
	formData.append('name', payload.name)
	formData.append('email', payload.email)
	formData.append('phone', payload.phone || '')
	formData.append('department', payload.department || '')
	formData.append('is_active', payload.is_active ? '1' : '0')
	if (payload.photo) {
		formData.append('photo', payload.photo)
	}

	const response = await http.post<ApiListResponse<Student> | Student>('/students', formData, {
		headers: {
			'Content-Type': 'multipart/form-data',
		},
	})
	return (response.data as ApiListResponse<Student>).data ?? (response.data as Student)
}

export const updateStudent = async (id: number, payload: Partial<CreateStudentPayload>) => {
	const formData = new FormData()
	if (payload.name) formData.append('name', payload.name)
	if (payload.email) formData.append('email', payload.email)
	if (payload.phone !== undefined) formData.append('phone', payload.phone || '')
	if (payload.department !== undefined) formData.append('department', payload.department || '')
	if (payload.is_active !== undefined) formData.append('is_active', payload.is_active ? '1' : '0')
	if (payload.photo) {
		formData.append('photo', payload.photo)
	}

	const response = await http.post<ApiListResponse<Student> | Student>(
		`/students/${id}?_method=PUT`,
		formData,
		{
			headers: {
				'Content-Type': 'multipart/form-data',
			},
		}
	)
	return (response.data as ApiListResponse<Student>).data ?? (response.data as Student)
}

export const archiveStudent = async (id: number) => {
	const response = await http.delete(`/students/${id}`)
	return response.data
}

export const downloadStudentIdCard = async (studentId: number) => {
	const response = await http.get(`/students/${studentId}/id-card`, {
		responseType: 'blob',
	})
	const url = window.URL.createObjectURL(new Blob([response.data]))
	const link = document.createElement('a')
	link.href = url
	link.setAttribute('download', `student-id-${studentId}.pdf`)
	document.body.appendChild(link)
	link.click()
	link.parentNode?.removeChild(link)
}

export const downloadAllIdCards = async () => {
	const response = await http.get('/students/export/all-id-cards', {
		responseType: 'blob',
	})
	const url = window.URL.createObjectURL(new Blob([response.data]))
	const link = document.createElement('a')
	link.href = url
	link.setAttribute('download', `student-ids-${new Date().toISOString().split('T')[0]}.pdf`)
	document.body.appendChild(link)
	link.click()
	link.parentNode?.removeChild(link)
}
