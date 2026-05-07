<template>
  <div class="landing-page">
    <!-- HERO -->
    <section class="hero">
      <div class="hero-text" data-aos="fade-right">
        <h1>Cegah Stunting,<br />itu Penting!</h1>
      </div>

      <div class="hero-image" data-aos="fade-left">
        <img :src="stuntingImg" alt="Ilustrasi Stunting" />
      </div>
    </section>

    <!-- MENU -->
    <section id="tentang" class="section menu-section">
      <h2 class="section-title" data-aos="fade-up">Tentang Stunting</h2>

      <div class="info-menu" data-aos="fade-up">
        <RouterLink to="/#pengertian" class="menu-card">Pengertian</RouterLink>
        <RouterLink to="/#penyebab" class="menu-card">Penyebab</RouterLink>
        <RouterLink to="/#dampak" class="menu-card">Dampak</RouterLink>
        <RouterLink to="/#pencegahan" class="menu-card">Pencegahan</RouterLink>
      </div>
    </section>
1
    <!-- PENGERTIAN -->
    <section id="pengertian" class="section two-column light pengertian-section">
      <div class="image-box" data-aos="zoom-in">
        <img :src="masImg" alt="Apa itu stunting" />
      </div>

      <div class="text-box pengertian-box" data-aos="fade-left">
        <div v-for="item in pengertian" :key="item.id_info">
          <h2 v-if="item.nama_info" class="section-title text-left">
            {{ item.nama_info }}
          </h2>

          <p v-if="item.isi_info" class="section-desc">
            {{ item.isi_info }}
          </p>
        </div>
      </div>
    </section>

    <!-- PENYEBAB -->
    <section class="section dark two-column penyebab-section">
      <div id="penyebab" class="text-box white-text penyebab-content" data-aos="fade-right">
        <h2 v-if="penyebabTitle" class="section-title text-left white">
          {{ penyebabTitle }}
        </h2>

        <p v-if="penyebabIntro" class="section-desc white penyebab-intro">
          {{ penyebabIntro }}
        </p>

        <template v-for="item in penyebab" :key="item.id_info">
          <template v-for="(block, index) in parsePenyebab(item)" :key="index">
            <p v-if="block.type === 'intro'" class="section-desc white penyebab-intro">
              {{ block.text }}
            </p>

            <div v-if="block.type === 'group'" class="penyebab-block">
              <h3 v-if="block.title">{{ block.title }}</h3>

              <ol class="penyebab-list">
                <li v-for="(point, pointIndex) in block.items" :key="pointIndex">
                  <strong>{{ point.title }}</strong>
                  <span v-if="point.desc">{{ point.desc }}</span>
                </li>
              </ol>
            </div>
          </template>
        </template>
      </div>

      <div class="image-box penyebab-image" data-aos="zoom-in">
        <img :src="mbaImg" alt="Penyebab stunting" />
      </div>
    </section>

    <!-- DAMPAK -->
    <section id="dampak" class="section light dampak-section">
      <div class="section-header dampak-header" data-aos="fade-up">
        <h2 v-if="dampakTitle" class="section-title">
          {{ dampakTitle }}
        </h2>

        <p v-if="dampakIntro" class="section-desc center">
          {{ dampakIntro }}
        </p>
      </div>

      <div class="dampak-grid">
        <div
          v-for="(item, index) in dampak"
          :key="item.id_info"
          class="dampak-card"
          :class="{ active: index % 2 === 1 }"
          data-aos="fade-up"
          :data-aos-delay="index * 120"
        >
          <div class="dampak-number">{{ index + 1 }}.</div>

          <div class="dampak-card-content">
            <h3>{{ formatDampak(item).title }}</h3>
            <p>{{ formatDampak(item).desc }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- PENCEGAHAN -->
    <section class="section dark pencegahan-section">
      <div id="pencegahan" class="section-header pencegahan-header">
        <h2 v-if="pencegahanTitle" class="section-title white">
          {{ pencegahanTitle }}
        </h2>

        <p v-if="pencegahanIntro" class="section-desc center white">
          {{ pencegahanIntro }}
        </p>
      </div>

      <div class="video-box" data-aos="zoom-in">
        <iframe
          v-if="videoUrl"
          :src="convertYoutube(videoUrl)"
          title="Video edukasi stunting"
          frameborder="0"
          allowfullscreen
        ></iframe>

        <p v-else class="video-empty">Video belum ditambahkan.</p>
      </div>
    </section>
  </div>
</template>

<script>
import stuntingImg from "@/assets/stunting.png";
import mbaImg from "@/assets/mba.png";
import masImg from "@/assets/mas.png";
import AOS from "aos";
import "aos/dist/aos.css";

export default {
  name: "LandingPageUser",

  data() {
    return {
      stuntingImg,
      mbaImg,
      masImg,
      informasi: [],
    };
  },

  computed: {
    informasiUrut() {
      return [...this.informasi].sort((a, b) => a.id_info - b.id_info);
    },

    pengertian() {
      return this.getByKategori("pengertian");
    },

    penyebabData() {
      return this.getSectionData("penyebab");
    },

    dampakData() {
      return this.getSectionData("dampak");
    },

    pencegahanData() {
      return this.getSectionData("pencegahan");
    },

    penyebab() {
      return this.penyebabData.items;
    },

    penyebabTitle() {
      return this.penyebabData.title;
    },

    penyebabIntro() {
      return this.penyebabData.intro;
    },

    dampak() {
      return this.dampakData.items.filter((item) => item.nama_info || item.isi_info);
    },

    dampakTitle() {
      return this.dampakData.title;
    },

    dampakIntro() {
      return this.dampakData.intro;
    },

    pencegahan() {
      return this.pencegahanData.items;
    },

    pencegahanTitle() {
      return this.pencegahanData.title;
    },

    pencegahanIntro() {
      return this.pencegahanData.intro;
    },

    videoPencegahan() {
      return this.pencegahan.find((item) => item.link_video || this.isYoutubeUrl(item.isi_info));
    },

    videoUrl() {
      if (!this.videoPencegahan) return "";

      return this.videoPencegahan.link_video || this.videoPencegahan.isi_info || "";
    },
  },

  methods: {
    /* ================= DATA HELPER ================= */
    getByKategori(kategori) {
      return this.informasiUrut.filter((item) => item.kategori === kategori);
    },

    getSectionData(kategori) {
      const headers = this.getByKategori(`${kategori}_header`);
      const items = this.getByKategori(kategori);

      return {
        title: this.getHeaderTitle(headers),
        intro: this.getHeaderIntro(headers),
        items,
      };
    },

    getHeaderTitle(headers) {
      const found = headers.find((item) => item.nama_info);
      return found ? found.nama_info : "";
    },

    getHeaderIntro(headers) {
      return headers
        .filter((item) => item.isi_info)
        .map((item) => item.isi_info)
        .join(" ");
    },

    /* ================= VIDEO HELPER ================= */
    isYoutubeUrl(text) {
      if (!text) return false;

      const value = String(text);

      return value.includes("youtube.com") || value.includes("youtu.be");
    },

    convertYoutube(url) {
      if (!url) return "";

      const cleanUrl = String(url).trim();

      if (cleanUrl.includes("embed/")) {
        return cleanUrl;
      }

      if (cleanUrl.includes("watch?v=")) {
        const videoId = cleanUrl.split("watch?v=")[1].split("&")[0];
        return `https://www.youtube.com/embed/${videoId}`;
      }

      if (cleanUrl.includes("youtu.be/")) {
        const videoId = cleanUrl.split("youtu.be/")[1].split("?")[0];
        return `https://www.youtube.com/embed/${videoId}`;
      }

      return cleanUrl;
    },

    /* ================= FORMAT CONTENT ================= */
    formatDampak(item) {
      const nama = item.nama_info ? String(item.nama_info).trim() : "";
      const isi = item.isi_info ? String(item.isi_info).trim() : "";

      if (nama) {
        return {
          title: nama,
          desc: isi,
        };
      }

      const lines = isi
        .replace(/\r/g, "")
        .split("\n")
        .map((line) => line.trim())
        .filter((line) => line !== "");

      return {
        title: lines[0] || "",
        desc: lines.slice(1).join(" "),
      };
    },

    parsePenyebab(item) {
      if (!item || !item.isi_info) return [];

      const lines = String(item.isi_info)
        .replace(/\r/g, "")
        .split("\n")
        .map((line) => line.trim())
        .filter((line) => line !== "");

      const result = [];
      let currentGroup = null;
      let currentItem = null;

      const pushCurrentItem = () => {
        if (currentGroup && currentItem) {
          currentGroup.items.push(currentItem);
          currentItem = null;
        }
      };

      const pushCurrentGroup = () => {
        pushCurrentItem();

        if (currentGroup) {
          result.push(currentGroup);
          currentGroup = null;
        }
      };

      lines.forEach((line) => {
        const isNumbered = /^\d+\.\s*/.test(line);
        const isGroupTitle = line.endsWith(":");

        if (isGroupTitle) {
          pushCurrentGroup();
          currentGroup = {
            type: "group",
            title: line,
            items: [],
          };
          return;
        }

        if (isNumbered) {
          if (!currentGroup) {
            currentGroup = {
              type: "group",
              title: item.nama_info || "",
              items: [],
            };
          }

          pushCurrentItem();

          const clean = line.replace(/^\d+\.\s*/, "");
          const parts = clean.split(" - ");

          currentItem = {
            title: parts[0] || "",
            desc: parts.slice(1).join(" - ") || "",
          };

          return;
        }

        if (currentItem) {
          currentItem.desc = currentItem.desc ? `${currentItem.desc} ${line}` : line;
          return;
        }

        if (!currentGroup) {
          result.push({
            type: "intro",
            text: line,
          });
        }
      });

      pushCurrentGroup();

      return result;
    },

    /* ================= SCROLL + AOS ================= */
    scrollToHash() {
      if (!this.$route.hash) return;

      const target = document.querySelector(this.$route.hash);

      if (!target) return;

      const navbar = document.querySelector("header");
      const offset = navbar ? navbar.offsetHeight : 90;
      const y = target.getBoundingClientRect().top + window.scrollY - offset - 20;

      window.scrollTo({
        top: y,
        behavior: "smooth",
      });
    },

    initAos() {
      AOS.init({
        duration: 900,
        once: false,
        mirror: true,
        easing: "ease-in-out",
        offset: 120,
      });

      AOS.refreshHard();
    },
    async loadInformasi() {
      try {
        const res = await fetch("http://127.0.0.1:8000/api/informasi");
        const data = await res.json();

        this.informasi = Array.isArray(data) ? data : [];

        this.$nextTick(() => {
          this.scrollToHash();
          this.initAos();
        });
      } catch (error) {
        console.error("Gagal mengambil informasi stunting:", error);
        this.informasi = [];

        this.$nextTick(() => {
          this.initAos();
        });
      }
    },
  },

  mounted() {
    this.loadInformasi();
  },
};
</script>

<style scoped>
.landing-page {
  background: #f4f4f4;
  color: #1f2937;
}

/* ================= HERO ================= */
.hero {
  background-color: #043873;
  background-image: url("@/assets/bg.png");
  background-size: cover;
  background-position: center;
  color: white;
  min-height: calc(100vh - 70px);
  display: grid;
  grid-template-columns: 1.2fr 1fr;
  align-items: center;
  padding: 80px 60px;
}

.hero-text h1 {
  font-size: 60px;
  font-weight: 800;
  line-height: 1.1;
}

.hero-image {
  text-align: center;
}

.hero-image img {
  max-width: 450px;
  width: 100%;
}

/* ================= SECTION GLOBAL ================= */
.section {
  padding: 70px 40px;
}

.section-title {
  margin: 0 0 18px;
  font-size: 35px;
  font-weight: 800;
  line-height: 1.2;
  color: #1f2937;
  text-align: center;
}

.section-title.text-left {
  text-align: left;
}

.section-title.white {
  color: white;
}

.section-desc {
  margin: 0;
  font-size: 16px;
  line-height: 1.7;
  color: #374151;
}

.section-desc.center {
  max-width: 650px;
  margin: 0 auto;
  text-align: center;
}

.section-desc.white {
  color: white;
}

.section-header {
  text-align: center;
  max-width: 760px;
  margin: 0 auto 45px;
}

/* ================= MENU ================= */
.menu-section {
  background: #f4f4f4;
}

.info-menu {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 20px;
  max-width: 1000px;
  margin: auto;
}

.menu-card {
  background: white;
  border: 2px solid #e5e7eb;
  border-radius: 12px;
  padding: 18px;
  text-align: center;
  font-weight: 600;
  color: #111827;
  text-decoration: none;
  transition: 0.2s;
}

.menu-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 6px 12px rgba(0, 0, 0, 0.12);
}

/* ================= LAYOUT ================= */
.two-column {
  display: grid;
  grid-template-columns: 1fr 1.2fr;
  gap: 40px;
  align-items: center;
}

.light {
  background: #f4f4f4;
}

.dark {
  background: #043873;
  color: white;
}

.image-box {
  text-align: center;
}

.image-box img {
  max-width: 420px;
  width: 100%;
}

.text-box {
  text-align: left;
}

/* ================= PENGERTIAN ================= */
.pengertian-box p {
  text-align: left;
}

/* ================= PENYEBAB ================= */
.penyebab-section {
  grid-template-columns: 1.1fr 0.9fr;
  min-height: 620px;
}

.penyebab-content {
  max-width: 760px;
}

.penyebab-intro {
  margin-bottom: 18px;
}

.penyebab-block {
  margin-bottom: 22px;
}

.penyebab-block h3 {
  font-size: 20px;
  font-weight: 700;
  margin-bottom: 12px;
}

.penyebab-list {
  padding-left: 28px;
  margin: 0;
}

.penyebab-list li {
  margin-bottom: 12px;
  padding-left: 4px;
  line-height: 1.45;
  font-size: 17px;
  color: white;
}

.penyebab-list li strong {
  display: block;
  font-weight: 700;
  margin-bottom: 3px;
}

.penyebab-list li span {
  display: block;
  opacity: 0.95;
}

.penyebab-list li::marker {
  font-weight: 700;
}

.penyebab-image img {
  max-width: 600px;
}

/* ================= DAMPAK ================= */
.dampak-section {
  padding: 80px 40px;
}

.dampak-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 22px;
  max-width: 1200px;
  margin: 0 auto;
}

.dampak-card {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  background: #ffffff;
  color: #111827;
  border: 1px solid #043873;
  border-radius: 8px;
  padding: 24px 22px;
  min-height: 250px;
  box-shadow: 0 8px 18px rgba(0, 0, 0, 0.04);
  transition: 0.3s ease;
}

.dampak-card.active {
  background: #043873;
  color: #ffffff;
  border-color: #043873;
}

.dampak-card:hover {
  transform: translateY(-6px);
  box-shadow: 0 12px 26px rgba(0, 0, 0, 0.12);
}

.dampak-number {
  font-size: 17px;
  font-weight: 800;
  line-height: 1.35;
  flex-shrink: 0;
}

.dampak-card-content h3 {
  font-size: 17px;
  font-weight: 800;
  line-height: 1.35;
  margin: 0 0 18px;
}

.dampak-card-content p {
  font-size: 14px;
  line-height: 1.65;
  margin: 0;
}

/* ================= PENCEGAHAN ================= */
.pencegahan-section {
  text-align: center;
}

.video-box {
  max-width: 900px;
  margin: 40px auto;
  background: #043873;
  padding: 20px;
  border-radius: 12px;
}

.video-box iframe {
  width: 100%;
  height: 450px;
  border-radius: 10px;
}

.video-empty {
  color: white;
}

/* ================= AOS FIX ================= */
:deep(h1),
:deep(h2),
:deep(h3),
:deep(p) {
  filter: none !important;
}

/* ================= RESPONSIVE ================= */
@media (max-width: 900px) {
  .hero,
  .two-column,
  .dampak-grid,
  .info-menu,
  .penyebab-section {
    grid-template-columns: 1fr;
  }

  .hero {
    padding: 40px 20px;
    text-align: center;
  }

  .hero-text h1 {
    font-size: 40px;
  }

  .section {
    padding: 40px 20px;
  }

  .section-title {
    font-size: 30px;
    text-align: center;
  }

  .section-title.text-left {
    text-align: center;
  }

  .section-desc {
    font-size: 15px;
  }

  .penyebab-content {
    max-width: 100%;
  }

  .penyebab-list li {
    font-size: 16px;
  }

  .penyebab-image img {
    max-width: 280px;
  }

  .dampak-card {
    min-height: auto;
  }

  .video-box iframe {
    height: 260px;
  }
}
</style>
