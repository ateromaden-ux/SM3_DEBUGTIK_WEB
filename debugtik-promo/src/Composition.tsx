import {
  AbsoluteFill,
  Easing,
  Interactive,
  Sequence,
  Track,
  interpolate,
  useCurrentFrame,
  useVideoConfig,
} from "remotion";

type ChapterProps = {
  readonly index: string;
  readonly section: string;
  readonly title: string;
  readonly description: string;
  readonly pointOne: string;
  readonly pointTwo: string;
  readonly pointThree: string;
  readonly motif: string;
  readonly accent: string;
};

const Chapter = ({
  index,
  section,
  title,
  description,
  pointOne,
  pointTwo,
  pointThree,
  motif,
  accent,
}: ChapterProps) => {
  const frame = useCurrentFrame();

  return (
    <AbsoluteFill
      style={{
        backgroundColor: "#07111d",
        backgroundImage:
          "radial-gradient(ellipse at 82% 46%, rgba(35, 91, 91, 0.32), transparent 42%), linear-gradient(135deg, #07111d 0%, #0c1928 58%, #101e2b 100%)",
        color: "#f4f7f5",
        fontFamily: "Arial, Helvetica, sans-serif",
        overflow: "hidden",
        padding: "94px 112px",
      }}
    >
      <div
        style={{
          position: "absolute",
          inset: 0,
          backgroundImage:
            "linear-gradient(rgba(179, 218, 210, 0.035) 1px, transparent 1px), linear-gradient(90deg, rgba(179, 218, 210, 0.035) 1px, transparent 1px)",
          backgroundSize: "72px 72px",
          maskImage:
            "linear-gradient(90deg, transparent 0%, black 47%, black 100%)",
          pointerEvents: "none",
        }}
      />
      <div
        style={{
          position: "absolute",
          left: 112,
          top: 98,
          width: 7,
          height: 45,
          backgroundColor: accent,
        }}
      />
      <Interactive.Div
        name={`${index} Section label`}
        style={{
          position: "absolute",
          left: 138,
          top: 98,
          color: "#a9b8c2",
          fontSize: 22,
          fontWeight: 700,
          letterSpacing: 4,
          textTransform: "uppercase",
          opacity: interpolate(frame, [0, 18], [0, 1], {
            easing: Easing.out(Easing.cubic),
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      >
        {section}
      </Interactive.Div>
      <Interactive.Div
        name={`${index} Main title`}
        style={{
          position: "absolute",
          left: 112,
          top: 242,
          width: 930,
          color: "#f4f7f5",
          fontSize: 88,
          fontWeight: 750,
          letterSpacing: -3,
          lineHeight: 1.04,
          whiteSpace: "pre-line",
          opacity: interpolate(frame, [3, 26], [0, 1], {
            easing: Easing.out(Easing.cubic),
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
          translate: interpolate(frame, [3, 26], ["0px 30px", "0px 0px"], {
            easing: Easing.out(Easing.cubic),
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      >
        {title}
      </Interactive.Div>
      <Interactive.Div
        name={`${index} Supporting message`}
        style={{
          position: "absolute",
          left: 118,
          top: 470,
          width: 820,
          color: "#c5d0d5",
          fontSize: 39,
          fontWeight: 400,
          lineHeight: 1.35,
          opacity: interpolate(frame, [12, 34], [0, 1], {
            easing: Easing.out(Easing.cubic),
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      >
        {description}
      </Interactive.Div>
      <div
        style={{
          position: "absolute",
          left: 118,
          top: 662,
          width: 780,
          height: 2,
          background:
            "linear-gradient(90deg, rgba(113, 220, 180, 0.85), rgba(113, 220, 180, 0))",
        }}
      />
      <Interactive.Div
        name={`${index} Feature one`}
        style={{
          position: "absolute",
          left: 118,
          top: 708,
          width: 740,
          color: "#e5eceb",
          fontSize: 28,
          fontWeight: 600,
          opacity: interpolate(frame, [18, 38], [0, 1], {
            easing: Easing.out(Easing.cubic),
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      >
        <span style={{ color: accent, marginRight: 20 }}>01</span>
        {pointOne}
      </Interactive.Div>
      <Interactive.Div
        name={`${index} Feature two`}
        style={{
          position: "absolute",
          left: 118,
          top: 770,
          width: 740,
          color: "#e5eceb",
          fontSize: 28,
          fontWeight: 600,
          opacity: interpolate(frame, [24, 44], [0, 1], {
            easing: Easing.out(Easing.cubic),
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      >
        <span style={{ color: accent, marginRight: 20 }}>02</span>
        {pointTwo}
      </Interactive.Div>
      <Interactive.Div
        name={`${index} Feature three`}
        style={{
          position: "absolute",
          left: 118,
          top: 832,
          width: 740,
          color: "#e5eceb",
          fontSize: 28,
          fontWeight: 600,
          opacity: interpolate(frame, [30, 50], [0, 1], {
            easing: Easing.out(Easing.cubic),
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
        }}
      >
        <span style={{ color: accent, marginRight: 20 }}>03</span>
        {pointThree}
      </Interactive.Div>
      <div
        style={{
          position: "absolute",
          right: 132,
          top: 206,
          width: 620,
          height: 620,
          border: `1px solid ${accent}55`,
          borderRadius: "50%",
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          opacity: interpolate(frame, [0, 36], [0, 0.9], {
            easing: Easing.out(Easing.cubic),
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          }),
          scale: interpolate(frame, [0, 42], [0.92, 1], {
            easing: Easing.out(Easing.cubic),
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
            output: "perceptual-scale",
          }),
        }}
      >
        <div
          style={{
            position: "absolute",
            inset: 25,
            border: "1px solid rgba(198, 219, 217, 0.15)",
            borderRadius: "50%",
          }}
        />
        <div
          style={{
            position: "absolute",
            width: 460,
            height: 1,
            background: `linear-gradient(90deg, transparent, ${accent}bb, transparent)`,
            rotate: "-38deg",
          }}
        />
        <Interactive.Div
          name={`${index} Graphic motif`}
          style={{
            color: accent,
            fontFamily: "Consolas, 'Courier New', monospace",
            fontSize: 172,
            fontWeight: 700,
            letterSpacing: -12,
            opacity: 0.88,
          }}
        >
          {motif}
        </Interactive.Div>
        <div
          style={{
            position: "absolute",
            right: 43,
            top: 100,
            width: 17,
            height: 17,
            borderRadius: "50%",
            backgroundColor: accent,
            boxShadow: `0 0 34px ${accent}`,
          }}
        />
      </div>
      <Interactive.Div
        name={`${index} Footer`}
        style={{
          position: "absolute",
          right: 118,
          bottom: 76,
          color: "#82949e",
          fontSize: 19,
          fontWeight: 700,
          letterSpacing: 3,
          textTransform: "uppercase",
        }}
      >
        DEBUGTIK&nbsp;&nbsp; /&nbsp;&nbsp; {index}
      </Interactive.Div>
      <div
        style={{
          position: "absolute",
          left: 0,
          right: 0,
          bottom: 0,
          height: 9,
          background:
            "linear-gradient(90deg, #4bddab 0%, #72dbd0 55%, #c1eaa6 100%)",
          opacity: 0.85,
        }}
      />
    </AbsoluteFill>
  );
};

export const MyComposition = () => {
  const { fps } = useVideoConfig();

  return (
    <Track name="DebugTIK launch story">
      <Sequence name="01 — Opening" durationInFrames={10 * fps}>
        <Chapter
          index="01"
          section="Belajar TIK · Mulai dari rasa ingin tahu"
          title={"Dari rasa ingin tahu,\nmenuju percaya diri."}
          description="Baca. Coba. Temukan. Perbaiki."
          pointOne="Belajar lewat pengalaman"
          pointTwo="Berani mencoba hal baru"
          pointThree="Memahami proses di balik jawaban"
          motif="{}"
          accent="#67e0b0"
        />
      </Sequence>
      <Sequence name="02 — DebugTIK" from={10 * fps} durationInFrames={8 * fps}>
        <Chapter
          index="02"
          section="Kenalan dengan DebugTIK"
          title="Belajar TIK\nsecara aktif."
          description="Materi, kuis, coding, dan debugging dalam satu alur belajar."
          pointOne="Pahami konsep"
          pointTwo="Latih kemampuan"
          pointThree="Lihat perkembangan"
          motif="</>"
          accent="#66e0b4"
        />
      </Sequence>
      <Sequence
        name="03 — Super Admin"
        from={18 * fps}
        durationInFrames={14 * fps}
      >
        <Chapter
          index="03"
          section="Web · Super Admin"
          title="Akun Guru,\nterkelola."
          description="Super Admin mengelola akun Guru yang menggunakan platform."
          pointOne="Kelola akun Guru"
          pointTwo="Jaga akses sesuai peran"
          pointThree="Siapkan ruang untuk mengajar"
          motif="01"
          accent="#69dcb7"
        />
      </Sequence>
      <Sequence
        name="04 — Materi pembelajaran"
        from={32 * fps}
        durationInFrames={18 * fps}
      >
        <Chapter
          index="04"
          section="Web · Guru"
          title="Dari materi,\nke latihan."
          description="Guru menata bahan belajar dan lampiran untuk digunakan siswa."
          pointOne="Kelola materi TIK"
          pointTwo="Sertakan lampiran belajar"
          pointThree="Hubungkan materi dengan latihan"
          motif="A→B"
          accent="#a8e277"
        />
      </Sequence>
      <Sequence
        name="05 — Pengaturan kuis"
        from={50 * fps}
        durationInFrames={18 * fps}
      >
        <Chapter
          index="05"
          section="Web · Kuis"
          title="Atur kuis\nsesuai kebutuhan."
          description="Guru menyiapkan pengaturan kuis dan menyusun pertanyaannya."
          pointOne="Tentukan judul dan KKM"
          pointTwo="Atur pengacakan soal"
          pointThree="Kelola pertanyaan kuis"
          motif="Q?"
          accent="#70d9dc"
        />
      </Sequence>
      <Sequence
        name="06 — Terbitkan dan pantau"
        from={68 * fps}
        durationInFrames={12 * fps}
      >
        <Chapter
          index="06"
          section="Web · Rekap nilai"
          title="Terbitkan.\nLalu pantau."
          description="Setelah kuis diterbitkan, Guru dapat meninjau rekap hasil siswa."
          pointOne="Publikasikan kuis"
          pointTwo="Tinjau rekap nilai"
          pointThree="Gunakan grafik untuk evaluasi"
          motif="↗"
          accent="#f2bd6d"
        />
      </Sequence>
      <Sequence
        name="07 — Beralih ke aplikasi"
        from={80 * fps}
        durationInFrames={8 * fps}
      >
        <Chapter
          index="07"
          section="Web ke mobile"
          title="Kelola dari web.\nBelajar di aplikasi."
          description="Pengelolaan Guru dan pengalaman belajar siswa saling melengkapi."
          pointOne="Guru mengelola konten"
          pointTwo="Siswa mengakses pembelajaran"
          pointThree="Progress belajar tercatat"
          motif="↔"
          accent="#66e0b4"
        />
      </Sequence>
      <Sequence
        name="08 — Modul dan lampiran"
        from={88 * fps}
        durationInFrames={15 * fps}
      >
        <Chapter
          index="08"
          section="Aplikasi · Materi siswa"
          title="Materi siap\ndipelajari."
          description="Siswa memilih modul dan membuka bahan belajar yang tersedia."
          pointOne="Jelajahi modul"
          pointTwo="Baca materi pembelajaran"
          pointThree="Akses lampiran"
          motif="TIK"
          accent="#a8e277"
        />
      </Sequence>
      <Sequence
        name="09 — Kuis siswa"
        from={103 * fps}
        durationInFrames={14 * fps}
      >
        <Chapter
          index="09"
          section="Aplikasi · Kuis"
          title="Pahami.\nJawab. Tinjau."
          description="Siswa mengerjakan kuis dan menerima hasil dari evaluasi sistem."
          pointOne="Latihan sesuai materi"
          pointTwo="Jawaban diperiksa sistem"
          pointThree="Gunakan hasil untuk belajar"
          motif="✓"
          accent="#70d9dc"
        />
      </Sequence>
      <Sequence
        name="10 — Coding Lab"
        from={117 * fps}
        durationInFrames={14 * fps}
      >
        <Chapter
          index="10"
          section="Aplikasi · Coding Lab"
          title="Tulis kode.\nJalankan. Debug."
          description="Siswa berlatih HTML, CSS, dan JavaScript dengan preview langsung."
          pointOne="Edit kode di Lab"
          pointTwo="Jalankan dan lihat preview"
          pointThree="Submit untuk menerima feedback"
          motif="</>"
          accent="#6dd3ed"
        />
      </Sequence>
      <Sequence
        name="11 — Progress siswa"
        from={131 * fps}
        durationInFrames={10 * fps}
      >
        <Chapter
          index="11"
          section="Aplikasi · Progress"
          title="Setiap langkah,\nterlihat."
          description="Siswa dapat meninjau perkembangan dan aktivitas belajarnya."
          pointOne="Lihat statistik progress"
          pointTwo="Tinjau aktivitas mingguan"
          pointThree="Jelajahi leaderboard"
          motif="↑"
          accent="#f2bd6d"
        />
      </Sequence>
      <Sequence
        name="12 — Penutup"
        from={141 * fps}
        durationInFrames={9 * fps}
      >
        <Chapter
          index="12"
          section="DebugTIK"
          title="Belajar.\nPraktik. Debug."
          description="Mulai dari satu langkah kecil. Lanjutkan dengan pemahaman."
          pointOne="Materi yang terarah"
          pointTwo="Latihan yang menantang"
          pointThree="Progress yang terus bertumbuh"
          motif="{}"
          accent="#67e0b0"
        />
      </Sequence>
    </Track>
  );
};
