/**
 * Text search that calls `onChange` once the user stops typing.
 * The search itself runs on the API, across every page of results.
 */
export const useDebouncedSearch = (onChange: () => void, delay = 300) => {
  const search = ref('')
  let timer: ReturnType<typeof setTimeout> | undefined
  watch(search, () => {
    clearTimeout(timer)
    timer = setTimeout(onChange, delay)
  })
  return search
}
