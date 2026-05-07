<template>
  <footer id="footer" class="footer">
    <div class="footer-top">
      <div class="footer-left">
        <div class="footer-brand">
          <img :src="logo" alt="Logo" />
          <h3>Stunting</h3>
        </div>

        <p>
          Website ini merupakan platform visualisasi spasial yang dirancang untuk memetakan tingkat
          risiko stunting di Provinsi Jawa Timur menggunakan metode clustering K-Means. Sistem ini
          menyajikan data secara informatif dan mudah dipahami, sehingga membantu pengguna memahami
          persebaran risiko stunting di berbagai wilayah serta mendukung pengambilan keputusan dalam
          upaya pencegahan dan penanggulangan stunting.
        </p>
      </div>

      <div class="footer-right">
        <h3>Lainnya</h3>

        <a
          href="https://www.pens.ac.id/"
          target="_blank"
          rel="noopener noreferrer"
          class="campus-link"
        >
          Politeknik Elektronika Negeri Surabaya
        </a>

        <div class="social-links">
          <a
            href="https://www.instagram.com/hwakhrsma_03/"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="Instagram"
          >
            <i class="fab fa-instagram"></i>
          </a>

          <a
            href="https://youtube.com/@kharismahawa7389?si=7Um00tPXKWgS5F8B"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="YouTube"
          >
            <i class="fab fa-youtube"></i>
          </a>

          <a
            href="https://wa.me/6285546693462"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="WhatsApp"
          >
            <i class="fab fa-whatsapp"></i>
          </a>
        </div>
      </div>
    </div>

    <div class="footer-divider"></div>

    <div class="footer-bottom">
      <span>© 2025 Hawa. All rights reserved.</span>
    </div>
  </footer>
</template>

<script>
import logo from "@/assets/logo.png";

export default {
  name: "PublicFooter",
  data() {
    return {
      logo,
    };
  },
};
</script>

<style scoped>
.footer {
  background: #043873;
  color: white;
  padding: 28px 60px 20px;
}

.footer-top {
  display: grid;
  grid-template-columns: 2fr 1.2fr;
  gap: 40px;
  margin-bottom: 20px;
}

.footer-left p {
  line-height: 1.6;
  margin-top: 12px;
  max-width: 720px;
  font-size: 13px;
  color: rgba(255, 255, 255, 0.95);
}

.footer-brand {
  display: flex;
  align-items: center;
  gap: 10px;
}

.footer-brand img {
  width: 30px;
  height: 30px;
  object-fit: contain;
}

.footer-brand h3,
.footer-right h3 {
  margin: 0;
  font-size: 21px;
  font-weight: 700;
}

.footer-right {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
}

.campus-link {
  margin-top: 16px;
  color: rgba(255, 255, 255, 0.95);
  text-decoration: none;
  font-size: 14px;
  line-height: 1.5;
  transition: all 0.3s ease;
  display: inline-block;
}

.social-links {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-top: 18px;
}

.social-links a {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.14);
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 16px;
  text-decoration: none;
  transition: all 0.3s ease;
}

.footer-divider {
  height: 1px;
  background: rgba(255, 255, 255, 0.35);
  margin: 16px 0;
}

.footer-bottom {
  font-size: 13px;
  color: rgba(255, 255, 255, 0.95);
}
@media (max-width: 900px) {
  .footer {
    padding: 28px 20px 20px;
  }

  .footer-top {
    grid-template-columns: 1fr;
    gap: 24px;
    margin-bottom: 20px;
  }

  .footer-brand h3,
  .footer-right h3 {
    font-size: 20px;
  }

  .footer-left p,
  .campus-link {
    font-size: 13px;
  }

  .social-links a {
    width: 34px;
    height: 34px;
    font-size: 15px;
  }
}
</style>
