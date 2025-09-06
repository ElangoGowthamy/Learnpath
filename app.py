from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
import pandas as pd
import numpy as np
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity
import neattext.functions as nfx
from typing import Optional

app = FastAPI()

# CORS configuration
app.add_middleware(
    CORSMiddleware,
    allow_origins=["http://localhost", "http://localhost:80", "http://localhost:8080"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Load the dataset
try:
    df = pd.read_csv('UdemyCleanedTitle.csv')
    # Replace np.nan with None and ensure course_title is a string column
    df = df.replace({np.nan: None})
    df['course_title'] = df['course_title'].astype(str).replace('None', '')  # Convert None to empty string
    if 'Clean_title' in df.columns:
        df['Clean_title'] = df['Clean_title'].astype(str).replace('None', '')
except FileNotFoundError:
    raise HTTPException(status_code=500, detail="UdemyCleanedTitle.csv not found")
except Exception as e:
    raise HTTPException(status_code=500, detail=f"Error loading CSV: {str(e)}")

# Initialize TF-IDF Vectorizer
tfidf = TfidfVectorizer()
tfidf_matrix = tfidf.fit_transform(df['Clean_title'].dropna())  # Handle None in Clean_title

# Compute cosine similarity matrix
cosine_sim = cosine_similarity(tfidf_matrix, tfidf_matrix)

# Function to get recommendations based on course title
def get_recommendations(course_title: str, cosine_sim=cosine_sim, df=df, top_n=20) -> Optional[list]:
    clean_title = nfx.remove_stopwords(course_title)
    clean_title = nfx.remove_special_characters(clean_title)
    
    # Filter out rows where course_title is None or empty
    valid_df = df[df['course_title'].notna() & (df['course_title'].str.strip() != '')]
    if valid_df.empty or not valid_df['course_title'].str.contains(course_title, case=False, na=False).any():
        return None
    
    idx = valid_df[valid_df['course_title'].str.contains(course_title, case=False, na=False)].index[0]
    
    sim_scores = list(enumerate(cosine_sim[idx]))
    sim_scores = sorted(sim_scores, key=lambda x: x[1], reverse=True)
    sim_scores = sim_scores[1:top_n+1]
    
    course_indices = [i[0] for i in sim_scores]
    
    recommendations = df.iloc[course_indices][['course_title', 'url', 'price', 'num_subscribers']].copy()
    recommendations['Similarity_Score'] = [i[1] for i in sim_scores]
    # Replace np.nan with None in recommendations
    recommendations = recommendations.replace({np.nan: None})
    return recommendations.to_dict(orient='records')

# Mock user-based recommendation
def get_user_recommendation(user_id: str) -> dict:
    if not user_id:
        user_id = "default_user"
    return {
        "course_id": "12345",
        "title": "Sample Course",
        "category": "Data Science",
        "difficulty": "Beginner",
        "confidence_score": 95
    }

@app.get("/recommendation")
async def recommendation(user_id: str):
    try:
        recommendation = get_user_recommendation(user_id)
        return {"recommendation": recommendation}
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

@app.get("/course_recommendation")
async def course_recommendation(course_title: str):
    try:
        recommendations = get_recommendations(course_title)
        if recommendations is None:
            raise HTTPException(status_code=404, detail=f"No recommendations found for course: {course_title}")
        return {"recommendations": recommendations}
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

@app.get("/courses")
async def get_courses():
    try:
        courses = df[['course_id', 'course_title', 'url', 'price', 'num_subscribers', 'subject', 'level', 'content_duration']].copy()
        # Replace np.nan with None
        courses = courses.replace({np.nan: None})
        return {"courses": courses.to_dict(orient='records')}
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

if __name__ == "__main__":
    import uvicorn
    uvicorn.run(app, host="0.0.0.0", port=8001)