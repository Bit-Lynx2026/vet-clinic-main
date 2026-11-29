import type { Metadata } from "next";
import "./globals.css";

export const metadata: Metadata = {
  title: "PawCare Veterinary Clinic",
  description: "Compassionate care for every paw.",
};

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return (
    <html lang="en">
      <body>{children}</body>
    </html>
  );
}
