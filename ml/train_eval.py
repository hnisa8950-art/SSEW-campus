import json
from pathlib import Path
import joblib
import numpy as np
import pandas as pd
from sklearn.base import clone
from sklearn.compose import ColumnTransformer
from sklearn.dummy import DummyClassifier
from sklearn.ensemble import GradientBoostingClassifier
from sklearn.impute import SimpleImputer
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import (
    accuracy_score,
    classification_report,
    confusion_matrix,
    f1_score,
    precision_score,
    recall_score,
)
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import OneHotEncoder, StandardScaler
from sklearn.tree import DecisionTreeClassifier

BASE_DIR = Path(__file__).resolve().parent
DATA_DIR = BASE_DIR / "data"
ARTIFACTS_DIR = BASE_DIR / "artifacts"
ARTIFACTS_DIR.mkdir(parents=True, exist_ok=True)

FEATURE_COLS = [
    "ips",
    "kehadiran_lms",
    "sks_lulus",
    "sks_diambil",
    "burnout",
    "status_ukt",
]
NUMERIC_COLS = ["ips", "kehadiran_lms", "sks_lulus", "sks_diambil", "burnout"]
CATEGORICAL_COLS = ["status_ukt"]
TARGET_COL = "risk_tier"
CLASSES = ["Aman", "Risiko Sedang", "Risiko Tinggi"]


def generate_anonymous_dataset(n_samples: int = 1200, seed: int = 42) -> pd.DataFrame:
    """Dataset sintetis anonim berbasis pola risiko akademik (tanpa data pribadi)."""
    rng = np.random.default_rng(seed)

    ips = np.clip(rng.normal(3.02, 0.58, n_samples), 1.0, 4.0).round(2)
    kehadiran_lms = np.clip(rng.normal(81.0, 15.0, n_samples), 20, 100).round(0)
    sks_diambil = rng.integers(14, 25, n_samples)
    rasio_sks = np.clip(0.55 + (ips - 1.5) * 0.16 + rng.normal(0, 0.08, n_samples), 0.25, 1.0)
    sks_lulus = np.clip(np.round(sks_diambil * rasio_sks), 0, sks_diambil).astype(int)
    burnout = np.clip(
        np.round(68 - (ips - 2.0) * 14 - (kehadiran_lms - 75) * 0.35 + rng.normal(0, 11, n_samples)),
        5,
        98,
    ).astype(int)

    prob_tunggakan = np.clip(0.12 + (ips < 2.6) * 0.28 + (burnout > 65) * 0.20, 0.05, 0.85)
    status_ukt = np.where(rng.random(n_samples) < prob_tunggakan, "Menunggak", "Lunas")

    risk_score = (
        np.maximum(0, 3.10 - ips) * 28.0
        + np.maximum(0, 80.0 - kehadiran_lms) * 0.55
        + np.maximum(0, 0.80 - (sks_lulus / np.maximum(sks_diambil, 1))) * 35.0
        + np.maximum(0, burnout - 50.0) * 0.45
        + np.where(status_ukt == "Menunggak", 16.0, 0.0)
        + rng.normal(0, 5.0, n_samples)
    )

    labels = np.where(
        risk_score >= 34.0,
        "Risiko Tinggi",
        np.where(risk_score >= 18.0, "Risiko Sedang", "Aman"),
    )

    return pd.DataFrame(
        {
            "kode_anonim": [f"ANON-{i+1:04d}" for i in range(n_samples)],
            "ips": ips,
            "kehadiran_lms": kehadiran_lms,
            "sks_lulus": sks_lulus,
            "sks_diambil": sks_diambil,
            "burnout": burnout,
            "status_ukt": status_ukt,
            TARGET_COL: labels,
        }
    )


def load_dataset() -> tuple[pd.DataFrame, str]:
    """Memuat CSV publik anonim dari ml/data/ jika ada, atau fallback sintetis anonim."""
    csv_files = sorted(DATA_DIR.glob("*.csv"))
    if csv_files:
        chosen = csv_files[0]
        df = pd.read_csv(chosen, sep=None, engine="python")
        rename_map = {}
        for col in df.columns:
            low = col.strip().lower()
            if low in {"ips", "admission grade", "curricular units 1st sem (grade)"} and "ips" not in df.columns:
                rename_map[col] = "ips"
            elif low in {"kehadiran_lms", "attendance"} and "kehadiran_lms" not in df.columns:
                rename_map[col] = "kehadiran_lms"
            elif low in {"sks_lulus", "curricular units 1st sem (approved)"} and "sks_lulus" not in df.columns:
                rename_map[col] = "sks_lulus"
            elif low in {"sks_diambil", "curricular units 1st sem (enrolled)"} and "sks_diambil" not in df.columns:
                rename_map[col] = "sks_diambil"
            elif low in {"burnout"} and "burnout" not in df.columns:
                rename_map[col] = "burnout"
            elif low in {"status_ukt", "tuition fees up to date", "debtor"} and "status_ukt" not in df.columns:
                rename_map[col] = "status_ukt"
            elif low in {"risk_tier", "target"} and TARGET_COL not in df.columns:
                rename_map[col] = TARGET_COL

        if rename_map:
            df = df.rename(columns=rename_map)

        required = set(FEATURE_COLS + [TARGET_COL])
        if required.issubset(df.columns):
            uci_map = {
                "Dropout": "Risiko Tinggi",
                "Enrolled": "Risiko Sedang",
                "Graduate": "Aman",
            }
            df[TARGET_COL] = df[TARGET_COL].replace(uci_map)
            if df["status_ukt"].dtype != object:
                df["status_ukt"] = np.where(df["status_ukt"] == 1, "Lunas", "Menunggak")
            for col in NUMERIC_COLS:
                df[col] = pd.to_numeric(df[col], errors="coerce")
            df = df.dropna(subset=FEATURE_COLS + [TARGET_COL]).reset_index(drop=True)
            if len(df) >= 100:
                return df, f"CSV Publik: {chosen.name}"

    return generate_anonymous_dataset(), "Dataset Sampel Anonim (Fallback Lokal)"


def build_preprocessor() -> ColumnTransformer:
    num_pipe = Pipeline(
        steps=[
            ("imputer", SimpleImputer(strategy="median")),
            ("scaler", StandardScaler()),
        ]
    )
    cat_pipe = Pipeline(
        steps=[
            ("imputer", SimpleImputer(strategy="most_frequent")),
            ("onehot", OneHotEncoder(handle_unknown="ignore")),
        ]
    )
    return ColumnTransformer(
        transformers=[
            ("num", num_pipe, NUMERIC_COLS),
            ("cat", cat_pipe, CATEGORICAL_COLS),
        ]
    )


def evaluate_predictions(y_true: pd.Series, y_pred: np.ndarray) -> dict:
    return {
        "macro_f1": round(float(f1_score(y_true, y_pred, average="macro", labels=CLASSES, zero_division=0)), 4),
        "precision_macro": round(float(precision_score(y_true, y_pred, average="macro", labels=CLASSES, zero_division=0)), 4),
        "recall_macro": round(float(recall_score(y_true, y_pred, average="macro", labels=CLASSES, zero_division=0)), 4),
        "accuracy": round(float(accuracy_score(y_true, y_pred)), 4),
        "confusion_matrix": confusion_matrix(y_true, y_pred, labels=CLASSES).tolist(),
        "per_class": classification_report(
            y_true, y_pred, labels=CLASSES, target_names=CLASSES, output_dict=True, zero_division=0
        ),
    }


def main() -> None:
    df, source_name = load_dataset()
    X = df[FEATURE_COLS].copy()
    y = df[TARGET_COL].copy()

    # 70% Train, 15% Validation, 15% Test (stratified, tanpa kebocoran data)
    X_train, X_temp, y_train, y_temp = train_test_split(
        X, y, test_size=0.30, random_state=42, stratify=y
    )
    X_val, X_test, y_val, y_test = train_test_split(
        X_temp, y_temp, test_size=0.50, random_state=42, stratify=y_temp
    )

    preprocessor = build_preprocessor()

    candidates = {
        "Majority Baseline": DummyClassifier(strategy="most_frequent"),
        "Logistic Regression": LogisticRegression(max_iter=1000, random_state=42),
        "Decision Tree": DecisionTreeClassifier(max_depth=6, min_samples_leaf=15, random_state=42),
        "Gradient Boosting": GradientBoostingClassifier(random_state=42),
    }

    val_results = {}
    test_results = {}
    fitted_pipelines = {}

    best_model_name = None
    best_val_f1 = -1.0

    for name, estimator in candidates.items():
        pipe = Pipeline(steps=[("prep", clone(preprocessor)), ("clf", estimator)])
        pipe.fit(X_train, y_train)
        fitted_pipelines[name] = pipe

        val_metrics = evaluate_predictions(y_val, pipe.predict(X_val))
        test_metrics = evaluate_predictions(y_test, pipe.predict(X_test))

        val_results[name] = val_metrics
        test_results[name] = test_metrics

        if name != "Majority Baseline" and val_metrics["macro_f1"] > best_val_f1:
            best_val_f1 = val_metrics["macro_f1"]
            best_model_name = name

    best_pipeline = fitted_pipelines[best_model_name]
    prep_fitted = best_pipeline.named_steps["prep"]
    clf_fitted = best_pipeline.named_steps["clf"]
    feature_names = prep_fitted.get_feature_names_out()

    if hasattr(clf_fitted, "feature_importances_"):
        raw_imp = np.asarray(clf_fitted.feature_importances_, dtype=float)
    elif hasattr(clf_fitted, "coef_"):
        raw_imp = np.mean(np.abs(np.asarray(clf_fitted.coef_, dtype=float)), axis=0)
    else:
        raw_imp = np.ones(len(feature_names), dtype=float)

    total_imp = float(np.sum(raw_imp)) or 1.0
    global_contributions = [
        {"feature": str(fname), "importance_norm": round(float(val / total_imp), 4)}
        for fname, val in sorted(zip(feature_names, raw_imp), key=lambda pair: pair[1], reverse=True)
    ]

    background_sample = X_train.sample(n=min(80, len(X_train)), random_state=42).reset_index(drop=True)

    bundle = {
        "best_model_name": best_model_name,
        "classes": CLASSES,
        "feature_cols": FEATURE_COLS,
        "pipeline": best_pipeline,
        "background_sample": background_sample,
        "train_medians": X_train[NUMERIC_COLS].median().to_dict(),
    }
    joblib.dump(bundle, ARTIFACTS_DIR / "model_bundle.joblib")

    report = {
        "dataset_source": source_name,
        "split_counts": {
            "total": int(len(df)),
            "train": int(len(X_train)),
            "validation": int(len(X_val)),
            "test": int(len(X_test)),
        },
        "classes": CLASSES,
        "best_model": best_model_name,
        "validation_metrics": val_results,
        "test_metrics": test_results,
        "global_feature_contributions": global_contributions,
    }

    with open(ARTIFACTS_DIR / "metrics_report.json", "w", encoding="utf-8") as f:
        json.dump(report, f, indent=2)

    print(f"Dataset: {source_name} (total={len(df)})")
    print(f"Split -> Train: {len(X_train)}, Val: {len(X_val)}, Test: {len(X_test)}")
    print(f"Best Model (by Validation Macro-F1): {best_model_name} (Val Macro-F1={best_val_f1:.4f})")
    print(f"Test Macro-F1 ({best_model_name}): {test_results[best_model_name]['macro_f1']:.4f}")
    print("Saved ml/artifacts/metrics_report.json and ml/artifacts/model_bundle.joblib")


if __name__ == "__main__":
    main()