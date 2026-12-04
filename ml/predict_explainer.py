import argparse
import json
from pathlib import Path
import joblib
import pandas as pd

BASE_DIR = Path(__file__).resolve().parent
ARTIFACTS_DIR = BASE_DIR / "artifacts"


def compute_local_contributions(bundle: dict, sample_df: pd.DataFrame, target_class: str) -> tuple[list[dict], float, float]:
    pipe = bundle["pipeline"]
    bg = bundle["background_sample"]
    classes = list(pipe.classes_)
    cls_idx = classes.index(target_class)

    base_prob = float(pipe.predict_proba(bg)[:, cls_idx].mean())
    pred_prob = float(pipe.predict_proba(sample_df)[:, cls_idx][0])
    total_delta = pred_prob - base_prob

    raw_impacts = {}
    for col in bundle["feature_cols"]:
        perturbed = sample_df.copy()
        if col in bundle["train_medians"]:
            perturbed[col] = bundle["train_medians"][col]
        else:
            perturbed[col] = bg[col].mode().iloc[0]
        p_without_col = float(pipe.predict_proba(perturbed)[:, cls_idx][0])
        raw_impacts[col] = pred_prob - p_without_col

    sum_raw = sum(abs(v) for v in raw_impacts.values()) or 1.0
    items = []
    for col, delta in raw_impacts.items():
        scaled = (delta / sum_raw) * total_delta
        raw_val = sample_df[col].iloc[0]
        val = raw_val.item() if hasattr(raw_val, "item") else raw_val
        items.append(
            {
                "feature": col,
                "value": val,
                "contribution": round(float(scaled), 4),
                "direction": "meningkatkan probabilitas kelas" if scaled > 0 else "menurunkan probabilitas kelas",
            }
        )

    items.sort(key=lambda x: abs(x["contribution"]), reverse=True)
    return items, round(base_prob, 4), round(pred_prob, 4)


def build_grounded_explanation(kode_anonim: str, predicted_tier: str, pred_prob: float, top_factors: list[dict]) -> dict:
    top_3 = top_factors[:3]
    factor_str = ", ".join(
        f"{f['feature']}={f['value']} ({f['contribution']:+.4f}, {f['direction']})"
        for f in top_3
    )
    summary = (
        f"Sampel {kode_anonim} diprediksi pada kategori '{predicted_tier}' "
        f"(probabilitas {pred_prob:.2%}). Fitur utama yang memengaruhi: {factor_str}."
    )

    if predicted_tier == "Risiko Tinggi":
        recommendation = "Eskalasi ke dosen wali dan layanan konseling akademik sesuai prosedur kampus (data tetap anonim)."
    elif predicted_tier == "Risiko Sedang":
        recommendation = "Pantau kehadiran LMS, beban SKS, dan kondisi burnout secara berkala."
    else:
        recommendation = "Pertahankan pola belajar dan kehadiran; lanjutkan pemantauan rutin."

    return {
        "grounded_on_model_output_only": True,
        "summary": summary,
        "recommended_action": recommendation,
        "top_features": top_3,
    }


def predict_sample(payload: dict) -> dict:
    bundle_path = ARTIFACTS_DIR / "model_bundle.joblib"
    if not bundle_path.exists():
        raise FileNotFoundError("model_bundle.joblib belum ditemukan. Jalankan train_eval.py dulu.")

    bundle = joblib.load(bundle_path)
    pipe = bundle["pipeline"]
    classes = list(pipe.classes_)

    kode_anonim = str(payload.get("kode_anonim", "ANON-SIM-01"))
    sample_row = {
        "ips": float(payload.get("ips", 3.0)),
        "kehadiran_lms": float(payload.get("kehadiran_lms", 80.0)),
        "sks_lulus": int(payload.get("sks_lulus", 18)),
        "sks_diambil": int(payload.get("sks_diambil", 20)),
        "burnout": int(payload.get("burnout", 30)),
        "status_ukt": str(payload.get("status_ukt", "Lunas")),
    }
    sample_df = pd.DataFrame([sample_row])[bundle["feature_cols"]]

    probs = pipe.predict_proba(sample_df)[0]
    prob_map = {cls: round(float(p), 4) for cls, p in zip(classes, probs)}
    predicted_tier = max(prob_map, key=prob_map.get)

    local_factors, base_prob, pred_prob = compute_local_contributions(bundle, sample_df, predicted_tier)
    explanation = build_grounded_explanation(kode_anonim, predicted_tier, pred_prob, local_factors)

    return {
        "kode_anonim": kode_anonim,
        "model_used": bundle["best_model_name"],
        "predicted_tier": predicted_tier,
        "base_probability": base_prob,
        "predicted_probability": pred_prob,
        "class_probabilities": prob_map,
        "local_feature_contributions": local_factors,
        "explanation": explanation,
    }


def main() -> None:
    parser = argparse.ArgumentParser(description="Prediksi sampel anonim + kontribusi fitur + penjelasan.")
    parser.add_argument("--kode", default="ANON-SIM-01")
    parser.add_argument("--ips", type=float, default=2.35)
    parser.add_argument("--kehadiran", type=float, default=62.0)
    parser.add_argument("--sks-lulus", type=int, default=12)
    parser.add_argument("--sks-diambil", type=int, default=20)
    parser.add_argument("--burnout", type=int, default=74)
    parser.add_argument("--ukt", default="Menunggak")
    args = parser.parse_args()

    result = predict_sample(
        {
            "kode_anonim": args.kode,
            "ips": args.ips,
            "kehadiran_lms": args.kehadiran,
            "sks_lulus": args.sks_lulus,
            "sks_diambil": args.sks_diambil,
            "burnout": args.burnout,
            "status_ukt": args.ukt,
        }
    )
    print(json.dumps(result, indent=2, ensure_ascii=False))


if __name__ == "__main__":
    main()