import ErrorPageClient from './not-found-client'

export default function Forbidden() {
    return <ErrorPageClient status={403} />
}
