export type FormType = {
  uid: string,
  title: string,
  description: string,
  publishedUTC: string,
  statistics: {
    day: number,
    week: number,
    month: number
  }
}
