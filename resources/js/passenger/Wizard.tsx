import { useEffect, useRef, useState } from 'react'
import { AlertCircle, ArrowRight, ArrowUpDown, CalendarClock, Camera, Check, ChevronDown, ChevronLeft, ChevronRight, FileClock, ImageIcon, Info, Lock, LogOut, Trash2, X } from 'lucide-react'
import { STATUS_META, type Report } from '../lib/data'
import { Badge, Banner, Button, CategoryBadge, cx, Dialog, Field, inputCls, Pill, RouteConnector, Sheet, Toggle, useCategories, useToast } from '../lib/ui'
import { reportApi, uploadApi } from '../lib/api'
import { useApp, type Draft } from './ctx'
import { StationPicker } from './Home'
import { ColorSwatches } from './Reports'
import { Screen, SectionTitle, TopBar } from './shell'

const MONTHS_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']
const MONTHS_FULL_ID = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']

const nowTimeStr = () => {
  const d = new Date()
  return `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`
}
const formatIndoDate = (d: Date) => `${d.getDate()} ${MONTHS_ID[d.getMonth()]} ${d.getFullYear()}`
const nowDateStr = () => formatIndoDate(new Date())
const parseIndoDate = (s: string): Date => {
  const parts = s.trim().split(/\s+/)
  if (parts.length === 3) {
    const day = Number(parts[0])
    const mon = MONTHS_ID.findIndex((m) => m.toLowerCase() === parts[1].toLowerCase())
    const yr = Number(parts[2])
    if (day && mon >= 0 && yr) return new Date(yr, mon, day)
  }
  return new Date()
}

type Item = {
  name: string
  category: string
  color: string
  cashApprox?: boolean
  cashNominal?: string
  cashMin?: string
  cashMax?: string
}
const EMPTY_ITEM: Item = { name: '', category: '', color: '', cashApprox: false, cashNominal: '', cashMin: '', cashMax: '' }
const fmtRp = (digits: string) => {
  const n = Number(digits.replace(/\D/g, ''))
  return n > 0 ? n.toLocaleString('id-ID') : ''
}
const buildCashName = (it: Partial<Item>) => {
  if (it.cashApprox) {
    const min = fmtRp(it.cashMin || '')
    const max = fmtRp(it.cashMax || '')
    return min && max ? `Uang Tunai (Kisaran Rp ${min} - Rp ${max})` : ''
  }
  const nom = fmtRp(it.cashNominal || '')
  return nom ? `Uang Tunai Rp ${nom}` : ''
}
const toMin = (t: string) => {
  const [h, m] = t.split(':').map(Number)
  return h * 60 + m
}

export function WizardScreen() {
  const { draft, setDraft, user, requireAuth, reports, setReports, replace, back, updateReport } = useApp()
  const { categories: CATEGORIES, nonShippable: NON_SHIPPABLE } = useCategories()
  const toast = useToast()
  const initialDraft = useRef(draft)
  const [prompt, setPrompt] = useState(!!draft)
  const [step, setStep] = useState<1 | 2>(1)
  const [items, setItems] = useState<Item[]>([{ ...EMPTY_ITEM }])
  const [openIdx, setOpenIdx] = useState(0)
  const [route, setRoute] = useState(() => ({ from: '', to: '', date: '', time: '' }))
  const [position, setPosition] = useState('')
  const [secret, setSecret] = useState('')
  const [photo, setPhoto] = useState<{ name: string; size: string } | null>(null)
  const [photoUrl, setPhotoUrl] = useState<string | null>(null)
  const [cashHasWrapper, setCashHasWrapper] = useState(false)
  const [notify, setNotify] = useState(true)
  const [errors, setErrors] = useState<Record<string, string>>({})
  const [limitMsg, setLimitMsg] = useState('')
  const [picker, setPicker] = useState<'from' | 'to' | null>(null)
  const [dateSheet, setDateSheet] = useState(false)
  const [exit, setExit] = useState(false)
  const [dup, setDup] = useState<Report | null>(null)
  const [busy, setBusy] = useState(false)
  const [failed, setFailed] = useState(false)
  const [dirty, setDirty] = useState(false)
  const fileRef = useRef<HTMLInputElement>(null)

  // Auto-save draft locally (guest or member) once the user starts typing
  useEffect(() => {
    if (!dirty || prompt) return
    const d: Draft = { items, ...route, position, secret, photo: photo?.name, notify, step, savedAt: nowTimeStr() }
    setDraft(d)
  }, [items, route, position, secret, photo, notify, step, dirty, prompt, setDraft])

  const touch = () => setDirty(true)
  const setItem = (i: number, patch: Partial<Item>) => {
    touch()
    setItems((its) => its.map((it, j) => (j === i ? { ...it, ...patch } : it)))
    setErrors((e) => ({ ...e, [`cat${i}`]: '', [`name${i}`]: '' }))
  }

  const validate1 = () => {
    const er: Record<string, string> = {}
    items.forEach((it, i) => {
      if (!it.category) er[`cat${i}`] = 'Pilih salah satu kategori.'
      if (it.category === 'Uang Tunai') {
        if (it.cashApprox) {
          const min = Number((it.cashMin || '').replace(/\D/g, ''))
          const max = Number((it.cashMax || '').replace(/\D/g, ''))
          if (!min || !max) er[`name${i}`] = 'Isi kisaran nominal minimum dan maksimum.'
          else if (max < min) er[`name${i}`] = 'Nominal maksimum harus lebih besar atau sama dengan minimum.'
        } else {
          const nom = Number((it.cashNominal || '').replace(/\D/g, ''))
          if (!nom) er[`name${i}`] = 'Masukkan nominal uang tunai.'
        }
      } else if (it.name.trim().length < 5) {
        er[`name${i}`] = 'Tulis nama dan merek barang (min. 5 karakter).'
      }
    })
    setErrors(er)
    const firstBad = items.findIndex((_, i) => er[`cat${i}`] || er[`name${i}`])
    if (firstBad >= 0) setOpenIdx(firstBad)
    return Object.keys(er).length === 0
  }
  const routeErr = route.from && route.to && route.from === route.to ? 'Stasiun keberangkatan dan tujuan tidak boleh sama.' : ''
  const routeReady = Boolean(route.from && route.to && !routeErr)
  const timeErr = route.date === nowDateStr() && route.time && toMin(route.time) > toMin(nowTimeStr()) ? 'Waktu tidak boleh melebihi saat ini.' : ''

  const findDupLocal = () =>
    reports.find(
      (r) =>
        !['selesai', 'dibatalkan', 'kedaluwarsa'].includes(r.status) &&
        r.from === route.from &&
        r.to === route.to &&
        r.date === route.date &&
        !!route.time &&
        !!r.time &&
        Math.abs(toMin(r.time) - toMin(route.time)) <= 120 &&
        r.items.some((ri) => items.some((it) => it.category === ri.category)),
    ) ?? null

  const doSubmit = async () => {
    setDup(null)
    setBusy(true)
    setFailed(false)
    try {
      const allCash = items.length > 0 && items.every((it) => it.category === 'Uang Tunai')
      const res = await reportApi.create({
        items: items.map((it) => ({
          name: it.category === 'Uang Tunai' ? buildCashName(it) || it.name : it.name,
          category: it.category,
          color: it.category === 'Uang Tunai' ? '-' : (it.color || 'Hitam'),
        })),
        from: route.from,
        to: route.to,
        date: route.date,
        time: route.time,
        position: position || 'Tidak diketahui',
        secret: secret || '',
        notify,
        photo_url: (allCash && !cashHasWrapper) ? undefined : (photoUrl || undefined),
      })
      const rep = res.report
      setReports((rs) => [rep, ...rs])
      setDraft(null)
      replace('wizardSuccess', { id: rep.id, count: items.length })
    } catch (err: any) {
      setFailed(true)
      toast(err.message || 'Gagal mengirim laporan. Coba lagi.', { tone: 'danger' })
    } finally {
      setBusy(false)
    }
  }

  const checkAndSubmit = async () => {
    const localD = findDupLocal()
    if (localD) {
      setDup(localD)
      return
    }
    if (user && route.from && route.to && route.date && items[0]?.category) {
      try {
        const res = await reportApi.checkDuplicate({
          from: route.from,
          to: route.to,
          date: route.date,
          time: route.time || '',
          category: items[0].category,
        })
        if (res.duplicate && res.report) {
          setDup(res.report)
          return
        }
      } catch {
        // Proceed with submission if pre-check network request fails
      }
    }
    await doSubmit()
  }

  const send = () => {
    if (!route.from || !route.to) {
      const msg = !route.from ? 'Pilih stasiun keberangkatan terlebih dahulu.' : 'Pilih stasiun tujuan terlebih dahulu.'
      setErrors((e) => ({ ...e, route: msg }))
      toast(msg, { tone: 'warn' })
      setPicker(!route.from ? 'from' : 'to')
      return
    }
    if (routeErr) {
      toast(routeErr, { tone: 'danger' })
      return
    }
    if (!route.date || !route.time) {
      toast('Pilih tanggal dan perkiraan jam terlebih dahulu.', { tone: 'warn' })
      setDateSheet(true)
      return
    }
    if (secret.trim().length < 15) {
      setErrors({ secret: 'Ciri khusus rahasia wajib diisi (min. 15 karakter) sebagai dasar verifikasi.' })
      toast('Ciri rahasia wajib diisi min. 15 karakter.', { tone: 'warn' })
      return
    }
    if (!user) {
      const localD = findDupLocal()
      return requireAuth(
        'Laporan Anda sudah siap. Masuk agar bisa dilacak dan Anda mendapat kabar saat barang ditemukan.',
        checkAndSubmit,
        localD ? 'Berhasil masuk. Kami menemukan laporan serupa.' : 'Berhasil masuk. Laporan Anda dikirim.'
      )
    }
    checkAndSubmit()
  }

  const onPhoto = async (f?: File) => {
    if (!f) return
    touch()
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) return setErrors((e) => ({ ...e, photo: 'Format harus JPG, PNG, atau WebP.' }))
    if (f.size > 5 * 1024 * 1024) return setErrors((e) => ({ ...e, photo: 'Ukuran foto melebihi 5 MB. Pilih foto lain.' }))
    setErrors((e) => ({ ...e, photo: '' }))
    try {
      const res = await uploadApi.upload(f)
      setPhoto({ name: f.name, size: (f.size / 1024 / 1024).toFixed(1) + ' MB' })
      setPhotoUrl(res.url)
      toast('Foto referensi berhasil diunggah.')
    } catch (err: any) {
      setErrors((e) => ({ ...e, photo: err.message || 'Gagal mengunggah foto.' }))
    }
  }

  const onBack = () => {
    if (step === 2) return setStep(1)
    if (dirty) return setExit(true)
    back()
  }

  return (
    <Screen
      header={
        <>
          <TopBar title="Buat Laporan Kehilangan" onBack={onBack} />
          <div className="shrink-0 border-b border-line bg-white px-5 py-3">
            <ol className="flex items-center gap-2" aria-label="Langkah">
              {[
                [1, 'Identitas Barang'],
                [2, 'Rute & Ciri Rahasia'],
              ].map(([n, l], i) => (
                <li key={n} className="flex flex-1 items-center gap-2" aria-current={step === n ? 'step' : undefined}>
                  <span className={cx('flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-bold', step > (n as number) ? 'bg-success text-white' : step === n ? 'bg-primary text-white' : 'bg-tint text-primary')}>
                    {step > (n as number) ? <Check className="size-4" aria-hidden /> : n}
                  </span>
                  <span className={cx('text-xs font-bold', step === n ? 'text-ink' : 'text-muted')}>{l}</span>
                  {i === 0 && <span className="h-0.5 flex-1 rounded bg-line" aria-hidden />}
                </li>
              ))}
            </ol>
          </div>
        </>
      }
      footer={
        step === 1 ? (
          <Button variant="cta" size="lg" full onClick={() => validate1() && setStep(2)}>
            Lanjut ke Rute & Ciri <ArrowRight className="size-5" aria-hidden />
          </Button>
        ) : (
          <Button variant="cta" size="lg" full loading={busy} disabled={!!routeErr} onClick={send}>
            {busy ? 'Mengirim...' : items.length > 1 ? `Kirim Laporan (${items.length} barang)` : 'Kirim Laporan'}
          </Button>
        )
      }
    >
      <div className="flex flex-col gap-3 p-5">
        {!user && (
          <Banner tone="info" icon={Info}>
            Anda mengisi sebagai tamu. Draf tersimpan di perangkat ini; masuk diperlukan saat mengirim.
          </Banner>
        )}
        {failed && (
          <Banner tone="danger" icon={AlertCircle} action={<Button size="sm" variant="outline" onClick={doSubmit}>Coba Lagi</Button>}>
            Laporan belum terkirim. Data Anda aman, coba lagi.
          </Banner>
        )}

        {step === 1 && (
          <>
            {items.map((it, i) => {
              const open = openIdx === i
              const ok = it.category && it.name.trim().length >= 5
              return (
                <section key={i} className={cx('rounded-[20px] bg-white', open && items.length > 1 ? 'border-2 border-primary' : 'border border-line')}>
                  {items.length > 1 && (
                    <div className="flex items-center gap-1 pl-4 pr-1">
                      <button onClick={() => setOpenIdx(open ? -1 : i)} aria-expanded={open} className="flex min-h-14 flex-1 items-center gap-2 text-left">
                        <span className="text-sm font-bold text-ink">
                          Barang {i + 1}
                          {it.name && `: ${it.name.slice(0, 22)}${it.name.length > 22 ? '…' : ''}`}
                        </span>
                        {ok && <Check className="size-4 text-success" aria-label="Lengkap" />}
                        <ChevronDown className={cx('ml-auto size-5 text-muted transition-transform', open && 'rotate-180')} aria-hidden />
                      </button>
                      <button
                        aria-label={`Hapus barang ${i + 1}`}
                        onClick={() => {
                          if (items.length === 1) return setLimitMsg('Minimal 1 barang dalam laporan.')
                          setItems((its) => its.filter((_, j) => j !== i))
                          setOpenIdx(0)
                        }}
                        className="flex size-11 items-center justify-center rounded-full text-muted hover:bg-danger-soft hover:text-danger"
                      >
                        <Trash2 className="size-4" aria-hidden />
                      </button>
                    </div>
                  )}
                  {(open || items.length === 1) && (
                    <div className={cx('flex flex-col gap-4 p-4', items.length > 1 && 'border-t border-line')}>
                      <div>
                        <p className="mb-2 text-xs font-semibold text-muted" id={`cat-l-${i}`}>
                          Kategori Barang <span className="text-cta">*</span>
                        </p>
                        <div role="group" aria-labelledby={`cat-l-${i}`} className="flex flex-wrap gap-2">
                          {CATEGORIES.map((c) => (
                            <Pill
                              key={c}
                              active={it.category === c}
                              onClick={() => {
                                if (c === 'Uang Tunai') {
                                  const next: Item = { ...it, category: c, color: '-', name: buildCashName(it) }
                                  setItem(i, next)
                                } else {
                                  setItem(i, { category: c, ...(it.category === 'Uang Tunai' ? { name: '', color: '' } : {}) })
                                }
                              }}
                            >
                              {c}
                            </Pill>
                          ))}
                        </div>
                        <div aria-live="polite">
                          {errors[`cat${i}`] && (
                            <p className="mt-1.5 flex items-center gap-1 text-xs font-medium text-danger">
                              <AlertCircle className="size-3.5" aria-hidden /> {errors[`cat${i}`]}
                            </p>
                          )}
                        </div>
                        {NON_SHIPPABLE.includes(it.category) && (
                          <Banner tone="warn" icon={Lock} className="mt-2">
                            Barang kategori ini hanya dapat diambil langsung di stasiun.
                          </Banner>
                        )}
                      </div>
                      {it.category === 'Uang Tunai' ? (
                        <div className="flex flex-col gap-3">
                          <label className="flex cursor-pointer items-center gap-2.5 text-xs font-semibold text-ink">
                            <input
                              type="checkbox"
                              checked={!!it.cashApprox}
                              onChange={(e) => {
                                const approx = e.target.checked
                                const next = { ...it, cashApprox: approx }
                                setItem(i, { cashApprox: approx, name: buildCashName(next) })
                              }}
                              className="size-4 rounded border-line text-primary focus:ring-primary"
                            />
                            Tidak tahu nominal pasti (isi perkiraan / kisaran)
                          </label>
                          {!it.cashApprox ? (
                            <Field label="Nominal Uang Tunai" required error={errors[`name${i}`]}>
                              {(a) => (
                                <div className="relative">
                                  <span className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-bold text-muted">Rp</span>
                                  <input
                                    {...a}
                                    inputMode="numeric"
                                    value={fmtRp(it.cashNominal || '')}
                                    onChange={(e) => {
                                      const digits = e.target.value.replace(/\D/g, '')
                                      const next = { ...it, cashNominal: digits }
                                      setItem(i, { cashNominal: digits, name: buildCashName(next) })
                                    }}
                                    placeholder="250.000"
                                    className={inputCls(!!errors[`name${i}`]) + ' h-12 pl-10 font-semibold tabular-nums'}
                                  />
                                </div>
                              )}
                            </Field>
                          ) : (
                            <Field label="Kisaran Nominal Uang Tunai" required error={errors[`name${i}`]}>
                              {() => (
                                <div className="grid grid-cols-2 gap-2.5">
                                  <div className="relative">
                                    <span className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-muted">Rp</span>
                                    <input
                                      inputMode="numeric"
                                      value={fmtRp(it.cashMin || '')}
                                      onChange={(e) => {
                                        const digits = e.target.value.replace(/\D/g, '')
                                        const next = { ...it, cashMin: digits }
                                        setItem(i, { cashMin: digits, name: buildCashName(next) })
                                      }}
                                      placeholder="Min (200.000)"
                                      className={inputCls(!!errors[`name${i}`]) + ' h-12 pl-9 text-sm font-semibold tabular-nums'}
                                    />
                                  </div>
                                  <div className="relative">
                                    <span className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-muted">Rp</span>
                                    <input
                                      inputMode="numeric"
                                      value={fmtRp(it.cashMax || '')}
                                      onChange={(e) => {
                                        const digits = e.target.value.replace(/\D/g, '')
                                        const next = { ...it, cashMax: digits }
                                        setItem(i, { cashMax: digits, name: buildCashName(next) })
                                      }}
                                      placeholder="Max (300.000)"
                                      className={inputCls(!!errors[`name${i}`]) + ' h-12 pl-9 text-sm font-semibold tabular-nums'}
                                    />
                                  </div>
                                </div>
                              )}
                            </Field>
                          )}
                        </div>
                      ) : (
                        <>
                          <Field label="Nama & Merek Barang" required counter={`${it.name.length}/80`} error={errors[`name${i}`]}>
                            {(a) => <input {...a} maxLength={80} value={it.name} onChange={(e) => setItem(i, { name: e.target.value })} placeholder="MacBook Air M2 Silver + Sleeve Hitam" className={inputCls(!!errors[`name${i}`]) + ' h-12'} />}
                          </Field>
                          <div>
                            <p className="mb-1 text-xs font-semibold text-muted">Warna Dominan</p>
                            <ColorSwatches value={it.color} onChange={(c) => setItem(i, { color: c })} />
                          </div>
                        </>
                      )}
                    </div>
                  )}
                </section>
              )
            })}
            <button
              onClick={() => {
                if (items.length >= 5) return setLimitMsg('Batas maksimum 5 barang per laporan.')
                if (!validate1()) return
                touch()
                setItems((its) => [...its, { ...EMPTY_ITEM }])
                setOpenIdx(items.length)
              }}
              className="flex min-h-12 items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-accent text-sm font-bold text-primary hover:bg-tint"
            >
              + Tambah Barang Lain <span className="font-semibold text-muted">({items.length}/5)</span>
            </button>
            <p aria-live="polite" className="text-center text-xs font-semibold text-warn">
              {limitMsg}
            </p>
            {items.length > 1 && <p className="text-center text-xs text-muted">Rute dan waktu diisi sekali untuk semua barang.</p>}
          </>
        )}

        {step === 2 && (
          <>
            <section className="rounded-2xl border border-line bg-white p-4">
              <SectionTitle action={!routeReady ? <span className="text-[11px] font-semibold text-cta">Wajib diisi dulu</span> : undefined}>
                Pilih Rute <span className="text-cta">*</span>
              </SectionTitle>
              <div
                className={cx(
                  'flex items-center gap-2 rounded-xl px-3.5 py-3 transition-colors',
                  errors.route || routeErr ? 'bg-danger-soft/40' : 'bg-tint/60',
                )}
              >
                <div className="min-w-0 flex-1">
                  <RouteConnector
                    gap="gap-4"
                    from={route.from ? `St. ${route.from}` : <span className="text-muted">Pilih Stasiun Keberangkatan</span>}
                    to={route.to ? `St. ${route.to}` : <span className="text-muted">Pilih Stasiun Tujuan</span>}
                    fromLabel="St. Keberangkatan"
                    toLabel="St. Tujuan"
                    onFrom={() => setPicker('from')}
                    onTo={() => setPicker('to')}
                  />
                </div>
                <button
                  type="button"
                  aria-label="Tukar rute"
                  onClick={() => {
                    touch()
                    setErrors((e) => ({ ...e, route: '' }))
                    setRoute((r) => ({ ...r, from: r.to, to: r.from }))
                  }}
                  className="flex size-10 shrink-0 items-center justify-center rounded-full border border-line bg-white text-primary hover:bg-tint"
                >
                  <ArrowUpDown className="size-4" aria-hidden />
                </button>
              </div>
              {(errors.route || routeErr) && (
                <p role="alert" className="mt-2 flex items-center gap-1 text-xs font-medium text-danger">
                  <AlertCircle className="size-3.5" aria-hidden /> {errors.route || routeErr}
                </p>
              )}
              <p className="mb-1.5 mt-3.5 text-xs font-semibold text-muted">
                Pilih Tanggal <span className="text-cta">*</span>
              </p>
              <button onClick={() => setDateSheet(true)} className={cx('inline-flex min-h-11 items-center gap-2 rounded-full bg-tint px-4 text-[13px] font-bold', route.date ? 'text-primary' : 'text-muted', timeErr && 'ring-2 ring-danger/70')}>
                <CalendarClock className="size-4 text-primary" aria-hidden />
                {route.date ? `${route.date} • ${route.time} WIB` : 'Pilih tanggal'}
              </button>
              {timeErr && (
                <p role="alert" className="mt-2 flex items-center gap-1 text-xs font-medium text-danger">
                  <AlertCircle className="size-3.5" aria-hidden /> {timeErr}
                </p>
              )}
            </section>
            <section className="flex flex-col gap-4 rounded-[20px] border border-line bg-white p-4">
              <GerbongPositionField
                value={position}
                onChange={(val) => {
                  touch()
                  setPosition(val)
                }}
              />
              <Field
                label={
                  <span className="inline-flex items-center gap-1">
                    <Lock className="size-3.5 text-primary" aria-hidden /> Deskripsi Ciri Khusus Rahasia
                  </span>
                }
                required
                counter={`${secret.length}/500`}
                error={errors.secret}
                helper={
                  <span className="inline-flex items-center gap-1">
                    <Lock className="size-3" aria-hidden /> Hanya dilihat Petugas CS saat verifikasi klaim.
                  </span>
                }
              >
                {(a) => (
                  <textarea
                    {...a}
                    rows={4}
                    maxLength={500}
                    value={secret}
                    onChange={(e) => {
                      touch()
                      setSecret(e.target.value)
                      setErrors((er) => ({ ...er, secret: '' }))
                    }}
                    placeholder={
                      items.some((it) => it.category === 'Uang Tunai')
                        ? 'Contoh: dibungkus amplop putih/cokelat, di dalam dompet, diikat karet, pecahan Rp 100.000/Rp 50.000, atau hanya uang tunai saja'
                        : 'Contoh: stiker khusus, isi tas, wallpaper, goresan, nomor seri'
                    }
                    className={inputCls(!!errors.secret) + ' resize-none py-3'}
                  />
                )}
              </Field>
              {items.every((it) => it.category === 'Uang Tunai') && (
                <label className="flex cursor-pointer items-center gap-2.5 rounded-xl bg-tint/60 px-3 py-2.5 text-xs font-semibold text-ink">
                  <input
                    type="checkbox"
                    checked={cashHasWrapper}
                    onChange={(e) => {
                      const has = e.target.checked
                      setCashHasWrapper(has)
                      if (!has) {
                        setPhoto(null)
                        setPhotoUrl(null)
                      }
                    }}
                    className="size-4 rounded border-line text-primary focus:ring-primary"
                  />
                  Uang memiliki pembungkus (amplop / dompet / plastik) — tambahkan foto referensi
                </label>
              )}
              {(!items.every((it) => it.category === 'Uang Tunai') || cashHasWrapper) && (
              <div>
                <p className="mb-1.5 text-xs font-semibold text-muted">
                  {items.some((it) => it.category === 'Uang Tunai') ? 'Upload Foto Referensi Pembungkus / Amplop' : 'Upload Foto Referensi'}
                </p>
                <input ref={fileRef} type="file" accept="image/*" className="sr-only" aria-label="Pilih foto referensi" onChange={(e) => onPhoto(e.target.files?.[0])} />
                {photo ? (
                  <div className="flex items-center gap-3 overflow-hidden rounded-2xl bg-tint p-3">
                    {photoUrl ? (
                      <img src={photoUrl} alt="Foto referensi" className="size-11 shrink-0 rounded-xl border border-line bg-white object-cover" />
                    ) : (
                      <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white text-primary">
                        <ImageIcon className="size-5" aria-hidden />
                      </span>
                    )}
                    <div className="min-w-0 flex-1">
                      <p className="truncate text-sm font-semibold text-ink">{photo.name}</p>
                      <p className="text-xs text-muted">{photo.size}</p>
                    </div>
                    <Check className="size-5 shrink-0 text-success" aria-label="Terunggah" />
                    <button aria-label="Hapus foto" onClick={() => (setPhoto(null), setPhotoUrl(null))} className="flex size-11 shrink-0 items-center justify-center rounded-full text-muted hover:bg-white">
                      <X className="size-4" aria-hidden />
                    </button>
                  </div>
                ) : (
                  <button onClick={() => fileRef.current?.click()} className={cx('flex w-full flex-col items-center gap-1.5 rounded-2xl border-2 border-dashed bg-tint/40 py-5 hover:bg-tint', errors.photo ? 'border-danger' : 'border-accent')}>
                    <Camera className="size-6 text-primary" aria-hidden />
                    <span className="text-sm font-bold text-primary">Pilih atau Ambil Foto</span>
                    <span className="text-xs text-muted">Opsional • Maks 5 MB (JPG/PNG)</span>
                  </button>
                )}
                <div aria-live="polite">
                  {errors.photo && (
                    <p className="mt-1.5 flex items-center gap-1 text-xs font-medium text-danger">
                      <AlertCircle className="size-3.5" aria-hidden /> {errors.photo}
                    </p>
                  )}
                </div>
              </div>
              )}
              <Toggle checked={notify} onChange={setNotify} label="Aktifkan Notifikasi Otomatis Email" description="Kami kabari lewat email begitu ada barang yang cocok." />
            </section>
          </>
        )}
      </div>

      <StationPicker
        open={!!picker}
        title={picker === 'from' ? 'Pilih Stasiun Keberangkatan' : 'Pilih Stasiun Tujuan'}
        onClose={() => setPicker(null)}
        onPick={(v) => {
          touch()
          const picked = v.replace('St. ', '')
          const current = picker!
          setErrors((e) => ({ ...e, route: '' }))
          setRoute((r) => ({ ...r, [current]: picked }))
          setPicker(null)
        }}
      />

      <IncidentDateTimeSheet
        open={dateSheet}
        date={route.date}
        time={route.time}
        onClose={() => setDateSheet(false)}
        onApply={(d, t) => {
          touch()
          setRoute((r) => ({ ...r, date: d, time: t }))
          setDateSheet(false)
        }}
      />

      {/* Duplicate detection */}
      <Sheet open={!!dup && Array.isArray(dup.items) && dup.items.length > 0} onClose={() => setDup(null)} title="Sepertinya Anda sudah melapor">
        {dup && Array.isArray(dup.items) && dup.items.length > 0 && (
          <div className="flex flex-col gap-4">
            <p className="text-sm leading-5 text-muted">Laporan serupa sudah ada. Membuat laporan ganda dapat memperlambat pencarian.</p>
            <div className="flex items-center gap-3 rounded-[20px] border-2 border-primary p-3.5">
              <CategoryBadge category={dup.items[0]?.category || 'Elektronik'} />
              <div className="min-w-0 flex-1">
                <p className="truncate text-sm font-bold text-ink">
                  #{dup.id} • {dup.items[0]?.name || 'Barang'}
                </p>
                <p className="truncate text-xs text-muted">
                  {dup.from} ⟶ {dup.to} • {dup.date}, {dup.time}
                </p>
                <Badge tone={STATUS_META[dup.status].tone} className="mt-1.5">
                  {STATUS_META[dup.status].label}
                </Badge>
              </div>
            </div>
            <div className="flex flex-col gap-2">
              <Button variant="cta" size="lg" full onClick={() => replace('tracking', { id: dup.id })}>
                Lihat Laporan Lama
              </Button>
              <Button
                variant="outline"
                size="lg"
                full
                onClick={() => {
                  updateReport(dup.id, (r) => ({
                    items: [...r.items, ...items.map((it, i) => ({ ...it, color: it.color || 'Hitam', sub: String.fromCharCode(65 + r.items.length + i) }))],
                    history: [...r.history, { t: '15:20', text: `Ditambah ${items.length} barang` }],
                  }))
                  setDraft(null)
                  toast(`Barang digabungkan ke #${dup.id}.`)
                  replace('tracking', { id: dup.id })
                }}
              >
                Gabungkan ke Laporan Lama
              </Button>
              <Button variant="ghost" full onClick={doSubmit}>
                Tetap Buat Laporan Baru
              </Button>
            </div>
          </div>
        )}
      </Sheet>

      <Dialog
        open={prompt && !!initialDraft.current?.items?.length}
        onClose={() => setPrompt(false)}
        icon={FileClock}
        title="Lanjutkan draf laporan Anda?"
        actions={
          <>
            <Button
              variant="cta"
              full
              onClick={() => {
                const d = initialDraft.current!
                if (d?.items?.length) setItems(d.items)
                if (d?.from || d?.to || d?.date || d?.time) setRoute({ from: d.from || '', to: d.to || '', date: d.date || '', time: d.time || '' })
                setPosition(d?.position || '')
                setSecret(d?.secret || '')
                setNotify(d?.notify ?? true)
                setStep(d?.step || 1)
                setDirty(true)
                setPrompt(false)
              }}
            >
              Lanjutkan
            </Button>
            <Button
              variant="ghost"
              full
              onClick={() => {
                setDraft(null)
                setPrompt(false)
              }}
            >
              Mulai Baru
            </Button>
          </>
        }
      >
        Draf terakhir disimpan pukul {initialDraft.current?.savedAt ?? '-'} WIB{initialDraft.current?.items?.[0]?.name ? ` • "${initialDraft.current.items[0].name}"` : ''}.
      </Dialog>

      <Dialog
        open={exit}
        onClose={() => setExit(false)}
        icon={LogOut}
        tone="warn"
        title="Keluar dari formulir?"
        actions={
          <>
            <Button
              variant="primary"
              full
              onClick={() => {
                setExit(false)
                toast('Draf disimpan.', { tone: 'info' })
                back()
              }}
            >
              Keluar & Simpan Draf
            </Button>
            <Button variant="ghost" full onClick={() => setExit(false)}>
              Lanjut Mengisi
            </Button>
          </>
        }
      >
        Data yang belum dikirim akan disimpan sebagai draf.
      </Dialog>
    </Screen>
  )
}

function parsePositionValue(pos: string): { gerbong: string; detail: string } {
  const trimmed = (pos || '').trim()
  if (!trimmed || trimmed.toLowerCase() === 'tidak diketahui') {
    return { gerbong: '', detail: '' }
  }
  const m = trimmed.match(/^Gerbong\s+(1[0-2]|[1-9])(?:\s*-\s*(.*))?$/i)
  if (m) {
    return { gerbong: `Gerbong ${m[1]}`, detail: (m[2] ?? '').trim() }
  }
  return { gerbong: 'Lainnya', detail: trimmed }
}

function formatPositionValue(gerbong: string, detail: string): string {
  if (!gerbong) return ''
  const d = detail.trim()
  if (gerbong === 'Lainnya') return d
  return d ? `${gerbong} - ${d}` : gerbong
}

export function GerbongPositionField({ value, onChange }: { value: string; onChange: (v: string) => void }) {
  const parsed = parsePositionValue(value)
  const [gerbong, setGerbong] = useState(parsed.gerbong)
  const [detail, setDetail] = useState(parsed.detail)

  useEffect(() => {
    const next = parsePositionValue(value)
    setGerbong(next.gerbong)
    setDetail(next.detail)
  }, [value])

  return (
    <div className="flex flex-col gap-3">
      <Field label="Posisi Gerbong / Titik Terakhir (Opsional)">
        {(a) => (
          <select
            {...a}
            value={gerbong}
            onChange={(e) => {
              const nextG = e.target.value
              const nextD = nextG ? detail : ''
              setGerbong(nextG)
              if (!nextG) setDetail('')
              onChange(formatPositionValue(nextG, nextD))
            }}
            className={inputCls() + ' h-12'}
          >
            <option value="">Pilih gerbong (opsional / tidak diketahui)</option>
            {Array.from({ length: 12 }, (_, i) => `Gerbong ${i + 1}`).map((g) => (
              <option key={g} value={g}>
                {g}
              </option>
            ))}
            <option value="Lainnya">Area Lain (Peron / Pintu / Stasiun)</option>
          </select>
        )}
      </Field>

      {gerbong !== '' && (
        <Field
          label={gerbong === 'Lainnya' ? 'Detail Lokasi (Opsional)' : `Detail Posisi di ${gerbong} (Opsional)`}
          helper="Opsional — misal: Rak Atas, Kursi Prioritas, atau Dekat Pintu."
        >
          {(a) => (
            <input
              {...a}
              value={detail}
              onChange={(e) => {
                const nextD = e.target.value
                setDetail(nextD)
                onChange(formatPositionValue(gerbong, nextD))
              }}
              placeholder={gerbong === 'Lainnya' ? 'Contoh: Peron 2 dekat tangga' : 'Contoh: Rak Atas, Kursi Prioritas'}
              className={inputCls() + ' h-12'}
            />
          )}
        </Field>
      )}
    </div>
  )
}

export function WizardSuccess({ id, count = 1 }: { id: string; count?: number }) {
  const { replace, tab } = useApp()
  return (
    <div className="flex h-full flex-col items-center justify-center gap-4 bg-white px-8 text-center">
      <span className="lf-pop flex size-24 items-center justify-center rounded-full bg-mint">
        <svg viewBox="0 0 48 48" className="size-14" aria-hidden>
          <circle cx="24" cy="24" r="22" fill="#38B26F" />
          <path className="lf-draw" d="M14 25l7 7 13-15" fill="none" stroke="#fff" strokeWidth="4.5" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
      </span>
      <h1 className="text-[22px] font-bold text-ink" role="status">
        Laporan Terkirim!
      </h1>
      <p className="text-sm text-muted">
        Nomor laporan Anda <b className="text-ink">#{id}</b>
      </p>
      {count > 1 && (
        <div className="flex flex-wrap justify-center gap-1.5">
          {Array.from({ length: count }, (_, i) => (
            <span key={i} className="rounded-full bg-tint px-3 py-1 text-xs font-bold text-primary">
              #{id}-{String.fromCharCode(65 + i)}
            </span>
          ))}
        </div>
      )}
      <p className="max-w-72 text-[13px] leading-5 text-muted">Petugas CS di sepanjang rute akan mulai mencari. Kami kabari lewat Email begitu ada kecocokan.</p>
      <div className="mt-4 flex w-full flex-col gap-2">
        <Button variant="cta" size="lg" full onClick={() => replace('tracking', { id })}>
          Lacak Laporan
        </Button>
        <Button variant="outline" size="lg" full onClick={() => tab('home')}>
          Kembali ke Beranda
        </Button>
      </div>
    </div>
  )
}

function to12HourParts(hhmm: string): { hour12: number; minute: number; period: 'AM' | 'PM' } {
  const [hRaw, mRaw] = (hhmm || '').split(':').map(Number)
  const h24 = Number.isFinite(hRaw) ? Math.min(23, Math.max(0, hRaw)) : 9
  const minute = Number.isFinite(mRaw) ? Math.min(59, Math.max(0, mRaw)) : 0
  const period: 'AM' | 'PM' = h24 >= 12 ? 'PM' : 'AM'
  const hour12 = h24 % 12 === 0 ? 12 : h24 % 12
  return { hour12, minute, period }
}

function to24HourStr(hour12: number, minute: number, period: 'AM' | 'PM'): string {
  const h = Math.min(12, Math.max(1, hour12))
  const m = Math.min(59, Math.max(0, minute))
  let h24 = h % 12
  if (period === 'PM') h24 += 12
  return `${String(h24).padStart(2, '0')}:${String(m).padStart(2, '0')}`
}

function IncidentDateTimeSheet({
  open,
  date,
  time,
  onClose,
  onApply,
}: {
  open: boolean
  date: string
  time: string
  onClose: () => void
  onApply: (date: string, time: string) => void
}) {
  const [draftDate, setDraftDate] = useState(() => date || nowDateStr())
  const initialParts = to12HourParts(time || nowTimeStr())
  const [hour12, setHour12] = useState<number>(initialParts.hour12)
  const [minute, setMinute] = useState<number>(initialParts.minute)
  const [period, setPeriod] = useState<'AM' | 'PM'>(initialParts.period)
  const [hourText, setHourText] = useState(() => String(initialParts.hour12).padStart(2, '0'))
  const [minText, setMinText] = useState(() => String(initialParts.minute).padStart(2, '0'))
  const [viewMonth, setViewMonth] = useState(() => {
    const parsed = parseIndoDate(date || nowDateStr())
    return new Date(parsed.getFullYear(), parsed.getMonth(), 1)
  })
  const hourListRef = useRef<HTMLDivElement>(null)
  const minListRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    if (!open) return
    const d = date || nowDateStr()
    const t = time || nowTimeStr()
    const p = to12HourParts(t)
    setDraftDate(d)
    setHour12(p.hour12)
    setMinute(p.minute)
    setPeriod(p.period)
    setHourText(String(p.hour12).padStart(2, '0'))
    setMinText(String(p.minute).padStart(2, '0'))
    const parsed = parseIndoDate(d)
    setViewMonth(new Date(parsed.getFullYear(), parsed.getMonth(), 1))
  }, [open, date, time])

  useEffect(() => {
    if (!open) return
    const timer = window.setTimeout(() => {
      const hBtn = hourListRef.current?.querySelector<HTMLButtonElement>(`[data-val="${hour12}"]`)
      const mBtn = minListRef.current?.querySelector<HTMLButtonElement>(`[data-val="${minute}"]`)
      hBtn?.scrollIntoView({ block: 'center', behavior: 'smooth' })
      mBtn?.scrollIntoView({ block: 'center', behavior: 'smooth' })
    }, 120)
    return () => window.clearTimeout(timer)
  }, [open, hour12, minute])

  const draftTime = to24HourStr(hour12, minute, period)
  const today = new Date()
  const todayMid = new Date(today.getFullYear(), today.getMonth(), today.getDate())

  const isToday = draftDate === formatIndoDate(todayMid)
  const liveNowTime = nowTimeStr()
  const timeErr = isToday && draftTime && toMin(draftTime) > toMin(liveNowTime)
    ? `Waktu yang dipilih (${draftTime} WIB) melewati jam saat ini (${liveNowTime} WIB).`
    : ''

  const selectHour = (h: number) => {
    const clamped = Math.min(12, Math.max(1, h))
    setHour12(clamped)
    setHourText(String(clamped).padStart(2, '0'))
  }

  const selectMinute = (m: number) => {
    const clamped = Math.min(59, Math.max(0, m))
    setMinute(clamped)
    setMinText(String(clamped).padStart(2, '0'))
  }

  // Build Monday-first calendar grid for viewMonth
  const year = viewMonth.getFullYear()
  const month = viewMonth.getMonth()
  const firstDayOfMonth = new Date(year, month, 1)
  const startOffset = (firstDayOfMonth.getDay() + 6) % 7 // Mon=0 .. Sun=6
  const daysInMonth = new Date(year, month + 1, 0).getDate()
  const canGoNextMonth = year < todayMid.getFullYear() || (year === todayMid.getFullYear() && month < todayMid.getMonth())

  const cells: Array<{ day: number; dateObj: Date; str: string } | null> = []
  for (let i = 0; i < startOffset; i++) cells.push(null)
  for (let d = 1; d <= daysInMonth; d++) {
    const dateObj = new Date(year, month, d)
    cells.push({ day: d, dateObj, str: formatIndoDate(dateObj) })
  }

  return (
    <Sheet
      open={open}
      onClose={onClose}
      title="Kapan barang tertinggal?"
      footer={
        <div className="flex flex-col gap-2">
          <p className="text-center text-xs text-muted">
            Waktu saat ini: <span className="font-semibold text-ink">{formatIndoDate(today)}, {liveNowTime} WIB</span>
          </p>
          <Button
            full
            size="lg"
            disabled={!!timeErr}
            className="bg-ink text-white hover:bg-[#122938]"
            onClick={() => onApply(draftDate, draftTime)}
          >
            Terapkan Tanggal &amp; Jam
          </Button>
        </div>
      }
    >
      {/* Interactive Mini Calendar */}
      <p className="mb-2 text-xs font-semibold text-muted">Pilih Tanggal</p>
      <div className="rounded-2xl border border-line bg-[#f7fbfd] p-3">
          <div className="mb-2.5 flex items-center justify-between">
            <button
              type="button"
              aria-label="Bulan sebelumnya"
              onClick={() => setViewMonth(new Date(year, month - 1, 1))}
              className="flex size-8 items-center justify-center rounded-xl border border-line bg-white text-ink hover:bg-tint"
            >
              <ChevronLeft className="size-4" aria-hidden />
            </button>
            <p className="text-sm font-bold text-ink">
              {MONTHS_FULL_ID[month]} {year}
            </p>
            <button
              type="button"
              aria-label="Bulan berikutnya"
              disabled={!canGoNextMonth}
              onClick={() => canGoNextMonth && setViewMonth(new Date(year, month + 1, 1))}
              className="flex size-8 items-center justify-center rounded-xl border border-line bg-white text-ink hover:bg-tint disabled:cursor-not-allowed disabled:opacity-35"
            >
              <ChevronRight className="size-4" aria-hidden />
            </button>
          </div>

          <div className="grid grid-cols-7 gap-1 text-center text-[11px] font-bold text-muted">
            {['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'].map((wd) => (
              <span key={wd} className="py-1">
                {wd}
              </span>
            ))}
          </div>

          <div className="mt-1 grid grid-cols-7 gap-1">
            {cells.map((cell, idx) => {
              if (!cell) return <span key={`empty-${idx}`} />
              const isFuture = cell.dateObj > todayMid
              const isSelected = cell.str === draftDate
              const isCellToday = cell.dateObj.getTime() === todayMid.getTime()
              return (
                <button
                  key={cell.str}
                  type="button"
                  disabled={isFuture}
                  onClick={() => setDraftDate(cell.str)}
                  className={cx(
                    'flex h-9 w-full items-center justify-center rounded-xl text-xs transition-colors',
                    isFuture
                      ? 'cursor-not-allowed text-muted opacity-35'
                      : isSelected
                        ? 'bg-ink font-bold text-white shadow-sm'
                        : isCellToday
                          ? 'bg-tint font-bold text-primary ring-1 ring-primary/40 hover:bg-tint/80'
                          : 'font-semibold text-ink hover:bg-white',
                  )}
                >
                  {cell.day}
                </button>
              )
            })}
          </div>
        </div>

      {/* Time Picker: Ketik / Scroll + AM/PM Buttons */}
      <div className="mt-4">
        <div className="mb-2 flex items-center justify-between">
          <p className="text-xs font-semibold text-muted">Perkiraan Jam (Ketik atau Scroll)</p>
          <span className="rounded-full bg-tint px-2.5 py-0.5 text-[11px] font-bold tabular-nums text-primary-dark">
            {draftTime} WIB
          </span>
        </div>

        <div className={cx('rounded-2xl border bg-[#f7fbfd] p-3', timeErr ? 'border-danger bg-danger-soft/30' : 'border-line')}>
          {/* Direct Type Inputs + AM/PM Segmented Buttons */}
          <div className="flex items-center gap-2">
            <div className="flex flex-1 items-center gap-1.5">
              <input
                type="text"
                inputMode="numeric"
                aria-label="Jam (1-12)"
                maxLength={2}
                value={hourText}
                onFocus={(e) => e.target.select()}
                onChange={(e) => {
                  const digits = e.target.value.replace(/\D/g, '').slice(0, 2)
                  setHourText(digits)
                  if (digits !== '') {
                    const n = Number(digits)
                    if (n >= 1 && n <= 12) setHour12(n)
                  }
                }}
                onBlur={() => selectHour(Number(hourText) || 12)}
                onWheel={(e) => {
                  e.preventDefault()
                  const next = e.deltaY < 0 ? (hour12 === 12 ? 1 : hour12 + 1) : (hour12 === 1 ? 12 : hour12 - 1)
                  selectHour(next)
                }}
                className={inputCls(!!timeErr) + ' h-12 bg-white text-center text-lg font-extrabold tabular-nums'}
              />
              <span className="text-lg font-extrabold text-ink" aria-hidden>:</span>
              <input
                type="text"
                inputMode="numeric"
                aria-label="Menit (00-59)"
                maxLength={2}
                value={minText}
                onFocus={(e) => e.target.select()}
                onChange={(e) => {
                  const digits = e.target.value.replace(/\D/g, '').slice(0, 2)
                  setMinText(digits)
                  if (digits !== '') {
                    const n = Number(digits)
                    if (n >= 0 && n <= 59) setMinute(n)
                  }
                }}
                onBlur={() => selectMinute(Number(minText) || 0)}
                onWheel={(e) => {
                  e.preventDefault()
                  const next = e.deltaY < 0 ? (minute === 59 ? 0 : minute + 1) : (minute === 0 ? 59 : minute - 1)
                  selectMinute(next)
                }}
                className={inputCls(!!timeErr) + ' h-12 bg-white text-center text-lg font-extrabold tabular-nums'}
              />
            </div>

            {/* Separate clickable AM / PM buttons */}
            <div role="group" aria-label="Pilih AM atau PM" className="grid shrink-0 grid-cols-2 gap-1 rounded-xl border border-line bg-white p-1">
              {(['AM', 'PM'] as const).map((p) => (
                <button
                  key={p}
                  type="button"
                  aria-pressed={period === p}
                  onClick={() => setPeriod(p)}
                  className={cx(
                    'h-10 rounded-lg px-3 text-xs font-extrabold transition-colors',
                    period === p ? 'bg-primary text-white shadow-sm' : 'text-muted hover:bg-tint hover:text-ink',
                  )}
                >
                  {p}
                </button>
              ))}
            </div>
          </div>

          {/* Scrollable Hour & Minute Selector */}
          <div className="mt-2.5 grid grid-cols-2 gap-2">
            <div>
              <p className="mb-1 text-center text-[10px] font-bold uppercase tracking-wider text-muted">Jam</p>
              <div
                ref={hourListRef}
                className="flex h-28 flex-col gap-1 overflow-y-auto rounded-xl border border-line bg-white p-1 snap-y lf-noscroll"
              >
                {Array.from({ length: 12 }, (_, idx) => idx + 1).map((h) => (
                  <button
                    key={h}
                    type="button"
                    data-val={h}
                    onClick={() => selectHour(h)}
                    className={cx(
                      'flex h-8 shrink-0 snap-center items-center justify-center rounded-lg text-xs font-bold tabular-nums transition-colors',
                      hour12 === h ? 'bg-tint text-primary ring-1 ring-primary/40' : 'text-ink hover:bg-canvas/50',
                    )}
                  >
                    {String(h).padStart(2, '0')}
                  </button>
                ))}
              </div>
            </div>
            <div>
              <p className="mb-1 text-center text-[10px] font-bold uppercase tracking-wider text-muted">Menit</p>
              <div
                ref={minListRef}
                className="flex h-28 flex-col gap-1 overflow-y-auto rounded-xl border border-line bg-white p-1 snap-y lf-noscroll"
              >
                {Array.from({ length: 60 }, (_, m) => m).map((m) => (
                  <button
                    key={m}
                    type="button"
                    data-val={m}
                    onClick={() => selectMinute(m)}
                    className={cx(
                      'flex h-8 shrink-0 snap-center items-center justify-center rounded-lg text-xs font-bold tabular-nums transition-colors',
                      minute === m ? 'bg-tint text-primary ring-1 ring-primary/40' : 'text-ink hover:bg-canvas/50',
                    )}
                  >
                    {String(m).padStart(2, '0')}
                  </button>
                ))}
              </div>
            </div>
          </div>
        </div>

        {timeErr && (
          <p role="alert" className="mt-1.5 flex items-center gap-1 text-xs font-medium text-danger">
            <AlertCircle className="size-3.5 shrink-0" aria-hidden /> {timeErr}
          </p>
        )}
      </div>
    </Sheet>
  )
}

