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

const triggerPdfDownload = (blob: Blob, fileName: string) => {
	const url = window.URL.createObjectURL(blob)
	const link = document.createElement('a')
	link.href = url
	link.setAttribute('download', fileName)
	document.body.appendChild(link)
	link.click()
	link.parentNode?.removeChild(link)
	window.URL.revokeObjectURL(url)
}

export const downloadAllBookBarcodes = async () => {
	const response = await http.get('/books/export/barcodes', {
		responseType: 'blob',
	})

	triggerPdfDownload(
		new Blob([response.data], { type: 'application/pdf' }),
		`all-book-barcodes-${new Date().toISOString().split('T')[0]}.pdf`
	)
}

export const downloadBookAllCopiesBarcodes = async (bookId: number) => {
	const response = await http.get(`/books/${bookId}/barcodes`, {
		responseType: 'blob',
	})

	triggerPdfDownload(
		new Blob([response.data], { type: 'application/pdf' }),
		`book-${bookId}-all-barcodes.pdf`
	)
}

export const downloadBookSelectedCopyBarcode = async (bookId: number, copyId: number) => {
	const response = await http.get(`/books/${bookId}/barcodes/copies/${copyId}`, {
		responseType: 'blob',
	})

	triggerPdfDownload(
		new Blob([response.data], { type: 'application/pdf' }),
		`book-${bookId}-copy-${copyId}-barcode.pdf`
	)
}
