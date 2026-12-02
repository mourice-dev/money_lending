FROM node:22-alpine
ENV NODE_ENV=production PORT=4000
WORKDIR /app
COPY package*.json ./
RUN npm ci --omit=dev
COPY src ./src
COPY sql ./sql
EXPOSE 4000
CMD ["npm", "start"]
