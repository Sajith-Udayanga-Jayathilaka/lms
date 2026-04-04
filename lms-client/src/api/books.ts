import http from './http'
import type { Book, CreateBookPayload } from '../types/book'

type ApiListResponse<T> = {
	data: T
}

export const getBooks = async () => {
	const response = await http.get<ApiListResponse<Book[]> | Book[]>('/books')
	return (response.data as ApiListResponse<Book[]>).data ?? (response.data as Book[])
}

export const getBook = async (bookId: number) => {
	const response = await http.get<ApiListResponse<Book> | Book>(`/books/${bookId}`)
	return (response.data as ApiListResponse<Book>).data ?? (response.data as Book)
}

export const createBook = async (payload: CreateBookPayload) => {
	const response = await http.post<ApiListResponse<Book> | Book>('/books', payload)
	return (response.data as ApiListResponse<Book>).data ?? (response.data as Book)
}

export const updateBook = async (bookId: number, payload: CreateBookPayload) => {
	const response = await http.put<ApiListResponse<Book> | Book>(`/books/${bookId}`, payload)
	return (response.data as ApiListResponse<Book>).data ?? (response.data as Book)
}

export const archiveBook = async (bookId: number) => {
	await http.delete(`/books/${bookId}`)
}
